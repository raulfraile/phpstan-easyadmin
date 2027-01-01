<?php

namespace Example\Entity;

use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

trait Dated
{
    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }
}

#[ORM\Embeddable]
class Address
{
    #[ORM\Column]
    public string $city = '';
}

#[ORM\Entity]
class Author
{
    #[ORM\Id, ORM\Column]
    public int $id;
    #[ORM\Column]
    private string $name = '';
    #[ORM\Embedded(class: Address::class)]
    public Address $address;

    public function getName(): string
    {
        return $this->name;
    }
}

#[ORM\Entity]
class Post
{
    use Dated;

    #[ORM\Id, ORM\Column]
    private int $id;
    #[ORM\Column]
    private string $title = '';
    #[ORM\Column]
    private bool $published = false;
    #[ORM\Column]
    private string $hidden = '';
    #[ORM\ManyToOne]
    private ?Author $author = null;
    /** @var Collection<int, Author> */
    #[ORM\ManyToMany(targetEntity: Author::class)]
    private Collection $reviewers;
    public string $password = '';
    public string $apiKey = '';
    public string $accessKey = '';
    public string $resetToken = '';

    public function getId(): int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function isPublished(): bool
    {
        return $this->published;
    }

    public function getAuthor(): ?Author
    {
        return $this->author;
    }

    /**
     * @return Collection<int, Author>
     */
    public function getReviewers(): Collection
    {
        return $this->reviewers;
    }

    public function summary(): string
    {
        return substr($this->title, 0, 10);
    }
}

class Magic
{
    public function __get(string $name): mixed
    {
        return $name;
    }
}

#[ORM\Entity]
#[ORM\InheritanceType('SINGLE_TABLE')]
class Animal
{
    #[ORM\Id, ORM\Column]
    public int $id;
}
