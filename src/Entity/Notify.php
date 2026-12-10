<?php

namespace Hgabka\LoggerBundle\Entity;

use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'hg_logger_notify')]
class Notify
{
    #[ORM\Id]
    #[ORM\Column(type: Types::INTEGER)]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    protected ?int $id = null;

    #[ORM\Column(name: 'controller', type: Types::STRING, nullable: true)]
    protected ?string $controller = null;

    #[ORM\Column(name: 'exception_class', type: Types::STRING, nullable: true)]
    protected ?string $exceptionClass = null;

    #[ORM\Column(name: 'message', type: Types::TEXT, nullable: true)]
    protected ?string $message = null;

    #[ORM\Column(name: 'code', type: Types::INTEGER, nullable: true)]
    protected ?int $code = null;

    #[ORM\Column(name: 'file', type: Types::STRING, nullable: true)]
    protected ?string $file = null;

    #[ORM\Column(name: 'line', type: Types::INTEGER, nullable: true)]
    protected ?int $line = null;

    #[ORM\Column(name: 'traces', type: Types::TEXT, nullable: true)]
    protected ?string $traces = null;

    #[ORM\Column(name: 'server_name', type: Types::STRING, nullable: true)]
    protected ?string $serverName = null;

    #[ORM\Column(name: 'redirect_url', type: Types::TEXT, nullable: true)]
    protected ?string $redirectUrl = null;

    #[ORM\Column(name: 'request_uri', type: Types::TEXT, nullable: true)]
    protected ?string $requestUri = null;

    #[ORM\Column(name: 'post', type: Types::TEXT, nullable: true)]
    protected ?string $post = null;

    #[ORM\Column(name: 'request', type: Types::TEXT, nullable: true)]
    protected ?string $request = null;

    #[ORM\Column(name: 'params', type: Types::TEXT, nullable: true)]
    protected ?string $params = null;

    #[ORM\Column(name: 'call_number', type: Types::INTEGER, nullable: true)]
    protected ?int $callNumber = null;

    #[ORM\Column(name: 'hash', type: Types::STRING, nullable: true)]
    protected ?string $hash = null;

    #[ORM\Column(name: 'send_again', type: Types::BOOLEAN, nullable: true)]
    protected ?bool $sendAgain = false;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    #[Gedmo\Timestampable(on: 'create')]
    protected ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    #[Gedmo\Timestampable(on: 'update')]
    protected ?DateTimeImmutable $updatedAt = null;

    /** @var Collection<int, NotifyCall> */
    #[ORM\OneToMany(targetEntity: NotifyCall::class, mappedBy: 'notify', cascade: ['all'], orphanRemoval: true)]
    #[Assert\Valid]
    protected Collection $calls;

    /**
     * Notify constructor.
     */
    public function __construct()
    {
        $this->calls = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function getController(): ?string
    {
        return $this->controller;
    }

    public function setController(?string $controller): self
    {
        $this->controller = $controller;

        return $this;
    }

    public function getExceptionClass(): ?string
    {
        return $this->exceptionClass;
    }

    public function setExceptionClass(?string $exceptionClass): self
    {
        $this->exceptionClass = $exceptionClass;

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(?string $message): self
    {
        $this->message = $message;

        return $this;
    }

    public function getCode(): ?int
    {
        return $this->code;
    }

    public function setCode(?int $code): self
    {
        $this->code = $code;

        return $this;
    }

    public function getFile(): ?string
    {
        return $this->file;
    }

    public function setFile(?string $file): self
    {
        $this->file = $file;

        return $this;
    }

    public function getLine(): ?int
    {
        return $this->line;
    }

    public function setLine(?int $line): self
    {
        $this->line = $line;

        return $this;
    }

    public function getTraces(): ?string
    {
        return $this->traces;
    }

    public function setTraces(?string $traces): self
    {
        $this->traces = $traces;

        return $this;
    }

    public function getRedirectUrl(): ?string
    {
        return $this->redirectUrl;
    }

    public function setRedirectUrl(?string $redirectUrl): self
    {
        $this->redirectUrl = $redirectUrl;

        return $this;
    }

    public function getRequestUri(): ?string
    {
        return $this->requestUri;
    }

    public function setRequestUri(?string $requestUri): self
    {
        $this->requestUri = $requestUri;

        return $this;
    }

    public function getPost(): ?string
    {
        return $this->post;
    }

    public function setPost(?string $post): self
    {
        $this->post = $post;

        return $this;
    }

    public function getRequest(): ?string
    {
        return $this->request;
    }

    public function setRequest(?string $request): self
    {
        $this->request = $request;

        return $this;
    }

    public function getParams(): ?string
    {
        return $this->params;
    }

    public function setParams(?string $params): self
    {
        $this->params = $params;

        return $this;
    }

    public function getCallNumber(): ?int
    {
        return $this->callNumber;
    }

    public function setCallNumber(?int $callNumber): self
    {
        $this->callNumber = $callNumber;

        return $this;
    }

    public function getHash(): ?string
    {
        return $this->hash;
    }

    public function setHash(?string $hash): self
    {
        $this->hash = $hash;

        return $this;
    }

    public function getSendAgain(): ?bool
    {
        return $this->sendAgain;
    }

    public function setSendAgain(?bool $sendAgain): self
    {
        $this->sendAgain = $sendAgain;

        return $this;
    }

    /**
     * @return Collection<int, NotifyCall>
     */
    public function getCalls(): Collection
    {
        return $this->calls;
    }

    /**
     * @param null|Collection<int, NotifyCall>|list<NotifyCall> $calls
     */
    public function setCalls(Collection|array|null $calls): self
    {
        $this->calls = $calls instanceof Collection ? $calls : new ArrayCollection($calls ?? []);

        return $this;
    }

    /**
     * Add call.
     */
    public function addCall(NotifyCall $call): self
    {
        if (!$this->calls->contains($call)) {
            $this->calls[] = $call;

            $call->setNotify($this);
        }

        return $this;
    }

    /**
     * Remove call.
     */
    public function removeCall(NotifyCall $call): self
    {
        $this->calls->removeElement($call);

        return $this;
    }

    /**
     * Sets createdAt.
     */
    public function setCreatedAt(?DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    /**
     * Returns createdAt.
     */
    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getServerName(): ?string
    {
        return $this->serverName;
    }

    public function setServerName(?string $serverName): self
    {
        $this->serverName = $serverName;

        return $this;
    }

    /**
     * Sets updatedAt.
     */
    public function setUpdatedAt(?DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    /**
     * Returns updatedAt.
     */
    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
