<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Entity\CouponType;
use App\Repository\CouponRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CouponRepository::class)]
class Coupon
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 64, unique: true)]
    private string $code;

    #[ORM\Column(length: 16, enumType: CouponType::class)]
    private CouponType $type;

    /** @var numeric-string */
    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $value;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): self
    {
        $this->code = $code;

        return $this;
    }

    public function getType(): CouponType
    {
        return $this->type;
    }

    public function setType(CouponType $type): self
    {
        $this->type = $type;

        return $this;
    }

    /** @return numeric-string */
    public function getValue(): string
    {
        return $this->value;
    }

    /** @param numeric-string $value */
    public function setValue(string $value): self
    {
        $this->value = $value;

        return $this;
    }
}
