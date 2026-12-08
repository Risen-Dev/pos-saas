# GrowPOS audit follow-ups

## Intent

Finish the concrete follow-ups from the project audit and the user's dropdown report: keep operational queues bounded, make form select arrows consistent and legible on every page, reduce repeated POS color literals, and run the release checks available in this workspace.

## Goals

- Kitchen board returns a bounded number of orders per status while keeping every active order reachable and showing total counts.
- Every single-choice HTML select uses one visible chevron with sufficient right padding; multiple selects remain native lists.
- Every modal dialog fades smoothly on open and close; reduced-motion users get near-instant transitions.
- Repeated POS brand colors use named Tailwind tokens without changing the established POS palette.
- Run local PHP, JS, formatting, asset build, and browser checks. Record that live staging checks require staging access.

## Non-goals

- Change payment, stock, tenant, authorization, kitchen status-transition, or ordering semantics.
- Hide or discard old kitchen orders.
- Redesign the POS or migrate frontend frameworks.
- Claim production readiness based only on local tests.

## Approaches

1. Add per-page icon markup and spacing fixes. Rejected because select behavior and arrow conflicts are repeated across many Blade views.
2. Define one global single-select presentation after Tailwind Forms, reserve right padding, and use one dark, token-colored SVG indicator. **Chosen:** it fixes the shared source and covers every view without markup churn; multi-selects are excluded.
3. Paginate the combined kitchen list. Rejected because each status column would show partial counts and navigation would be unclear.
4. Cursor-paginate each kitchen status column independently, with full counts and an oldest-first order. **Chosen:** each column remains usable, bounded, and all active orders remain reachable.

## Design

Use the current Laravel/Blade/Tailwind/Alpine stack. Add semantic `pos` color tokens for repeated cashier colors, then replace repeated arbitrary color values in the POS template while retaining one-off status colors. Add a global `select:not([multiple]):not([size])` rule with `appearance: none`, one SVG background arrow, high-contrast ink, and at least 2.75rem end padding. Kitchen controller provides separate 20-item cursor paginators for queued, preparing, and ready orders plus grouped total counts. Use the same 180–200 ms opacity transition for all Alpine modals and the native QR dialog, with reduced-motion override. Tests cover the CSS contract, token contract, modal transition contract, kitchen pagination/counts, and browser computed styles on representative pages. No remote deploy or provider request is part of this work.

## Constraints

- Preserve all existing working-tree changes and business rules.
- Do not add dependencies.
- Do not count test/build success as staging or live-provider verification.
- Keep `prefers-reduced-motion`, visible focus, native keyboard operation, and Indonesian copy.
