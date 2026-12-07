<?php

namespace App\Data;

use App\Support\Invoicing\InvoiceLineMath;

readonly class InvoiceLineData
{
  public function __construct(
    public string $name,
    public float $quantity,
    public float $unitPriceExVat,
    public float $vatRate,
    public float $discountExVat = 0.0,
    public ?string $nameAr = null,
    public ?string $unitCode = null,
    public ?string $vatZatcaCategory = null,
  ) {}

  public function netExVat(): float
  {
    return \App\Support\VatPricing::lineAmountsFromUnitEx(
      $this->unitPriceExVat,
      $this->quantity,
      $this->vatRate,
      $this->discountExVat,
    )['net'];
  }

  public function vatAmount(): float
  {
    return \App\Support\VatPricing::lineAmountsFromUnitEx(
      $this->unitPriceExVat,
      $this->quantity,
      $this->vatRate,
      $this->discountExVat,
    )['vat'];
  }

  public function lineIncVat(): float
  {
    return \App\Support\VatPricing::lineAmountsFromUnitEx(
      $this->unitPriceExVat,
      $this->quantity,
      $this->vatRate,
      $this->discountExVat,
    )['line_inc'];
  }
}
