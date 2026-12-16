<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    public $timestamps = false;

    protected $fillable = ['due_date', 'invoice_number', 'currency'];

    protected $appends = ['total'];

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('id');
    }

    protected function total(): Attribute
    {
        return Attribute::get(function () {
            $total = BigDecimal::of('0.00');
            foreach ($this->items as $item) {
                $total = $total->plus($item->line_total);
            }

            return (string) $total;
        });
    }
}
