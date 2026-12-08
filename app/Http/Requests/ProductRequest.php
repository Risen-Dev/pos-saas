<?php

namespace App\Http\Requests;

use App\Services\RetailQuantity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'numeric' => ':attribute harus berupa angka.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'boolean' => ':attribute harus berupa ya atau tidak.',
            'string' => ':attribute harus berupa teks.',
            'decimal' => ':attribute harus memiliki maksimal :decimal angka di belakang koma.',
            'min.numeric' => ':attribute minimal :min.',
            'max.numeric' => ':attribute maksimal :max.',
            'min.string' => ':attribute minimal :min karakter.',
            'max.string' => ':attribute maksimal :max karakter.',
            'max.array' => ':attribute maksimal berisi :max pilihan.',
            'unique' => ':attribute sudah digunakan.',
            'exists' => ':attribute yang dipilih tidak tersedia.',
            'in' => ':attribute yang dipilih tidak tersedia.',
            'image' => ':attribute harus berupa gambar.',
            'mimes' => ':attribute harus berformat :values.',
        ];
    }

    public function attributes(): array
    {
        return [
            'product_name' => 'nama katalog',
            'sell_price' => 'harga jual',
            'category_name' => 'nama kategori',
            'category_id' => 'kategori',
            'sku' => 'kode SKU',
            'barcode' => 'barcode',
            'type' => 'jenis item',
            'cost_price' => 'harga modal',
            'stock' => 'stok awal',
            'min_stock' => 'peringatan stok minimum',
            'image' => 'foto',
            'base_unit' => 'satuan dasar',
            'units.*.name' => 'nama satuan jual',
            'units.*.factor' => 'isi satuan jual',
            'units.*.price' => 'harga satuan jual',
            'price_tiers.*.min_quantity' => 'jumlah minimum harga grosir',
            'price_tiers.*.price' => 'harga grosir',
        ];
    }

    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['admin', 'manager'], true);
    }

    public function rules(): array
    {
        return [
            'base_unit' => 'sometimes|required|string|max:20',
            'allow_fraction' => 'sometimes|boolean',
            'price_tiers' => 'sometimes|array|max:10',
            'price_tiers.*.min_quantity' => 'required|numeric|decimal:0,3|min:0.001|max:100000|distinct',
            'price_tiers.*.price' => 'required|integer|min:0|max:100000000',
            'units' => 'sometimes|array|max:10',
            'units.*.id' => ['nullable', 'integer', 'distinct', Rule::exists('product_units', 'id')->where('product_id', $this->route('product')?->id ?? 0)],
            'units.*.name' => 'required|string|max:30|distinct',
            'units.*.factor' => 'required|numeric|decimal:0,3|min:0.001|max:1000000',
            'units.*.price' => 'required|integer|min:0|max:100000000',
            'category_name' => 'nullable|string|max:100',
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('tenant_id', $this->user()->tenant_id)],
            'sku' => ['required', 'string', 'max:255', Rule::unique('products', 'sku')->ignore($this->route('product'))],
            'barcode' => ['nullable', 'string', 'max:100', Rule::unique('products', 'barcode')->where('tenant_id', $this->user()->tenant_id)->ignore($this->route('product'))],
            'product_name' => 'required|string|max:255',
            'type' => 'required|in:product,service',
            'sell_price' => 'required|numeric|min:0|max:100000000',
            'cost_price' => 'nullable|numeric|min:0|max:100000000',
            'stock' => 'nullable|numeric|decimal:0,3|min:0|max:1000000',
            'min_stock' => 'nullable|numeric|decimal:0,3|min:0|max:1000000',
            'manage_stock' => 'sometimes|boolean',
            'requires_preparation' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (blank($this->input('sku'))) {
            $this->merge(['sku' => $this->route('product')?->sku ?? 'ITEM-'.Str::uuid()]);
        }
        foreach (['units' => ['name', 'factor', 'price'], 'price_tiers' => ['min_quantity', 'price']] as $key => $fields) {
            if (is_array($this->input($key))) {
                $rows = array_values(array_filter($this->input($key), fn ($row) => ! is_array($row) || collect($fields)->contains(fn ($field) => filled($row[$field] ?? null))));
                $this->merge([$key => $rows]);
            }
        }
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->isNotEmpty() || $this->boolean('allow_fraction')) {
                return;
            }
            $values = array_merge([$this->input('stock', 0), $this->input('min_stock', 0)], array_column($this->input('units', []), 'factor'), array_column($this->input('price_tiers', []), 'min_quantity'));
            foreach ($values as $value) {
                if (RetailQuantity::ticks($value ?? 0) % 1000 !== 0) {
                    $validator->errors()->add('allow_fraction', 'Aktifkan jumlah pecahan untuk stok, kemasan, atau batas grosir yang tidak bulat.');
                    break;
                }
            }
        }];
    }

    public function catalogData(): array
    {
        $data = $this->safe()->except(['image', 'units', 'category_name']);
        $tracked = $data['type'] === 'product' && $this->boolean('manage_stock');

        return array_merge($data, [
            'base_unit' => $data['base_unit'] ?? 'pcs',
            'allow_fraction' => $this->boolean('allow_fraction'),
            'price_tiers' => $data['price_tiers'] ?? [],
            'requires_preparation' => $data['type'] === 'product' && $this->boolean('requires_preparation'),
            'manage_stock' => $tracked,
            'stock' => $tracked ? ($data['stock'] ?? 0) : 0,
            'min_stock' => $tracked ? ($data['min_stock'] ?? 0) : 0,
            'is_active' => $this->boolean('is_active'),
            'cost_price' => $data['cost_price'] ?? 0,
        ]);
    }
}
