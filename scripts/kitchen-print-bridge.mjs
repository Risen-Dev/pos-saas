#!/usr/bin/env node
// GrowPOS - jembatan printer dapur.
//
// Jalankan di satu komputer/laptop di toko yang satu jaringan dengan printer dapur.
// Skrip ini mengambil tiket dapur dari GrowPOS lalu mengirimnya ke printer thermal
// jaringan (ESC/POS, port 9100). Alamat printer diatur di GrowPOS: Pengaturan usaha.
//
// Kebutuhan: Node.js 18 atau lebih baru (https://nodejs.org). Tidak perlu paket lain.
//
// Cara pakai:
//   GROWPOS_URL=https://alamat-growpos-anda GROWPOS_PRINTER_TOKEN=gpk_xxx node growpos-printer-dapur.mjs
// atau:
//   node growpos-printer-dapur.mjs https://alamat-growpos-anda gpk_xxx
//
// Biarkan jendela ini tetap terbuka selama jam buka. Bila skrip berhenti atau printer mati,
// pesanan tetap tercatat dan tiket bisa dicetak manual dari halaman Dapur.

import net from "node:net";

const baseUrl = (process.env.GROWPOS_URL || process.argv[2] || "").replace(
    /\/+$/,
    "",
);
const token = process.env.GROWPOS_PRINTER_TOKEN || process.argv[3] || "";
const intervalMs = Number(process.env.GROWPOS_POLL_MS || 3000);

if (!baseUrl || !token) {
    console.error(
        "Isi alamat GrowPOS dan token printer.\nContoh: node growpos-printer-dapur.mjs https://alamat-growpos-anda gpk_xxx",
    );
    process.exit(1);
}

const log = (message) =>
    console.log(`[${new Date().toLocaleTimeString("id-ID")}] ${message}`);

async function api(path, options = {}) {
    const response = await fetch(`${baseUrl}/api/kitchen-bridge${path}`, {
        ...options,
        headers: {
            Accept: "application/json",
            "Content-Type": "application/json",
            Authorization: `Bearer ${token}`,
            ...(options.headers || {}),
        },
        signal: AbortSignal.timeout(15000),
    });
    if (response.status === 401) {
        throw Object.assign(
            new Error(
                "Token ditolak. Buat token baru di GrowPOS: Pengaturan usaha > Printer dapur.",
            ),
            { fatal: true },
        );
    }
    if (!response.ok) throw new Error(`GrowPOS menjawab ${response.status}`);
    return response.json();
}

function sendToPrinter(host, port, data, timeoutMs = 8000) {
    return new Promise((resolve, reject) => {
        const socket = net.createConnection({ host, port });
        const fail = (error) => {
            socket.destroy();
            reject(error);
        };
        socket.setTimeout(timeoutMs, () =>
            fail(new Error(`Printer ${host}:${port} tidak menjawab`)),
        );
        socket.once("error", (error) =>
            fail(new Error(`Printer ${host}:${port}: ${error.message}`)),
        );
        socket.once("connect", () => {
            socket.end(data, () => resolve());
        });
    });
}

let warned = false;

async function tick() {
    const { jobs } = await api("/jobs");
    warned = false;
    for (const job of jobs) {
        try {
            await sendToPrinter(
                job.host,
                job.port,
                Buffer.from(job.data, "base64"),
            );
            await api(`/jobs/${job.id}`, {
                method: "POST",
                body: JSON.stringify({ status: "printed" }),
            });
            log(`Tiket #${job.id} tercetak.`);
        } catch (error) {
            log(`Tiket #${job.id} gagal: ${error.message}`);
            await api(`/jobs/${job.id}`, {
                method: "POST",
                body: JSON.stringify({
                    status: "failed",
                    error: error.message,
                }),
            }).catch(() => {});
        }
    }
}

async function loop() {
    try {
        await tick();
    } catch (error) {
        if (error.fatal) {
            console.error(error.message);
            process.exit(1);
        }
        if (!warned)
            log(
                `Belum terhubung ke GrowPOS: ${error.message}. Mencoba lagi...`,
            );
        warned = true;
    }
    setTimeout(loop, intervalMs);
}

log(
    `Jembatan printer dapur aktif untuk ${baseUrl}. Tekan Ctrl+C untuk berhenti.`,
);
loop();
