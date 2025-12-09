<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'activity')]
class Activity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Username who performed action
    #[ORM\Column(length: 180)]
    private ?string $username = null;

    // User roles (comma separated)
    #[ORM\Column(length: 80)]
    private ?string $role = null;

    // Short action name (login, create_product, delete_order...)
    #[ORM\Column(length: 120)]
    private ?string $action = null;

    // Target data / object affected (optional)
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $target = null;

    // Optional longer description (nullable)
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    // When the activity happened
    #[ORM\Column]
    private ?\DateTimeImmutable $timestamp = null;

    public function __construct()
    {
        $this->timestamp = new \DateTimeImmutable('now');
    }

    // ----------------- Getters / Setters -----------------

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): self
    {
        $this->username = $username;
        return $this;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(string $role): self
    {
        $this->role = $role;
        return $this;
    }

    public function getAction(): ?string
    {
        return $this->action;
    }

    public function setAction(string $action): self
    {
        $this->action = $action;
        return $this;
    }

    public function getTarget(): ?string
    {
        return $this->target;
    }

    public function setTarget(?string $target): self
    {
        $this->target = $target;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function getTimestamp(): ?\DateTimeImmutable
    {
        return $this->timestamp;
    }

    public function setTimestamp(\DateTimeImmutable $timestamp): self
    {
        $this->timestamp = $timestamp;
        return $this;
    }
}
