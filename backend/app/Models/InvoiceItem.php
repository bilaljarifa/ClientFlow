<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['description', 'quantity', 'unit_price'];

    protected $hidden = ['id', 'invoice_id'];

    protected $casts = ['quantity' => 'integer', 'unit_price' => 'decimal:2'];

    protected $appends = ['line_total'];

    protected function lineTotal(): Attribute
    {
        return Attribute::get(fn () => (string) BigDecimal::of($this->unit_price)->multipliedBy($this->quantity));
    }
}
