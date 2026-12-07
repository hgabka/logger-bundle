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

    #[ORM\Column(type: Types::STRING, name: 'controller', nullable: true)]
    protected ?string $controller = null;

    #[ORM\Column(type: Types::STRING, name: 'exception_class', nullable: true)]
    protected ?string $exceptionClass = null;

    #[ORM\Column(type: Types::TEXT, name: 'message', nullable: true)]
    protected ?string $message = null;

    #[ORM\Column(type: Types::INTEGER, name: 'code', nullable: true)]
    protected ?int $code = null;

    #[ORM\Column(type: Types::STRING, name: 'file', nullable: true)]
    protected ?string $file = null;

    #[ORM\Column(type: Types::INTEGER, name: 'line', nullable: true)]
    protected ?int $line = null;

    #[ORM\Column(type: Types::TEXT, name: 'traces', nullable: true)]
    protected ?string $traces = null;

    #[ORM\Column(type: Types::STRING, name: 'server_name', nullable: true)]
    protected ?string $serverName = null;

    #[ORM\Column(type: Types::TEXT, name: 'redirect_url', nullable: true)]
    protected ?string $redirectUrl = null;

    #[ORM\Column(type: Types::TEXT, name: 'request_uri', nullable: true)]
    protected ?string $requestUri = null;

    #[ORM\Column(type: Types::TEXT, name: 'post', nullable: true)]
    protected ?string $post = null;

    #[ORM\Column(type: Types::TEXT, name: 'request', nullable: true)]
    protected ?string $request = null;

    #[ORM\Column(type: Types::TEXT, name: 'params', nullable: true)]
    protected ?string $params = null;

    #[ORM\Column(type: Types::INTEGER, name: 'call_number', nullable: true)]
    protected ?int $callNumber = null;

    #[ORM\Column(type: Types::STRING, name: 'hash', nullable: true)]
    protected ?string $hash = null;

    #[ORM\Column(type: Types::BOOLEAN, name: 'send_again', nullable: true)]
    protected ?bool $sendAgain = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, name: 'created_at')]
    #[Gedmo\Timestampable(on: 'create')]
    protected ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, name: 'updated_at')]
    #[Gedmo\Timestampable(on: 'update')]
    protected ?DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(targetEntity: NotifyCall::class, cascade: ['all'], mappedBy: 'notify', orphanRemoval: true)]
    #[Assert\Valid]
    protected Collection|array|null $calls;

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

    /**
     * @return string
     */
    public function getSendAgain(): bool|string|null
    {
        return $this->sendAgain;
    }

    /**
     * @param string $sendAgain
     */
    public function setSendAgain(bool|string|null $sendAgain): self
    {
        $this->sendAgain = $sendAgain;

        return $this;
    }

    /**
     * @return ArrayCollection|NotifyCall[]
     */
    public function getCalls(): Collection|array|null
    {
        return $this->calls;
    }

    /**
     * @param ArrayCollection|NotifyCall[] $calls
     */
    public function setCalls(Collection|array|null $calls): self
    {
        $this->calls = $calls;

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
     *
     * @return $this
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
     *
     * @return $this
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
