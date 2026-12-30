<?php

namespace Hgabka\LoggerBundle\Helper;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\LoggerBundle\Entity\Notify;
use Hgabka\LoggerBundle\Entity\NotifyCall;
use Hgabka\LoggerBundle\Logger\ExceptionLogger;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use InvalidArgumentException;
use LogicException;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

use function in_array;
use function is_array;
use function is_object;
use function is_string;

class ExceptionNotifier
{
    /** @var null|array<string, mixed> */
    protected ?array $config = null;

    /**
     * ExceptionNotifier constructor.
     */
    public function __construct(
        protected Registry $doctrine,
        protected MailerInterface $mailer,
        protected RequestStack $requestStack,
        protected ExceptionLogger $logger,
        protected HgabkaUtils $hgabkaUtils,
        protected bool $isDebug,
    ) {
    }

    /**
     * @param array<string, mixed> $config
     */
    public function setConfig(array $config): self
    {
        $this->config = $config;

        return $this;
    }

    public function isFileLoggingEnabled(): bool
    {
        if (!$this->isLoggingEnabled()) {
            return false;
        }

        return $this->typeSuits('file');
    }

    public function isDatabaseLoggingEnabled(): bool
    {
        if (!$this->isLoggingEnabled()) {
            return false;
        }

        return $this->typeSuits('database');
    }

    public function isLoggingEnabled(): bool
    {
        $logEnv = $this->config['logging']['enabled'];
        if ($this->isDebug) {
            return in_array($logEnv, ['always', 'debug'], true);
        }

        return in_array($logEnv, ['always', 'prod'], true);
    }

    public function isMailSendingEnabled(): bool
    {
        $mailEnv = $this->config['mails']['enabled'];
        if ($this->isDebug) {
            return in_array($mailEnv, ['always', 'debug'], true);
        }

        return in_array($mailEnv, ['always', 'prod'], true);
    }

    public function getMasterRequest(): ?Request
    {
        return $this->requestStack->getMainRequest();
    }

    public function isEnabled(): bool
    {
        return $this->isMailSendingEnabled() || $this->isLoggingEnabled();
    }

    /**
     * @throws ORMException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     * @throws SuspiciousOperationException
     * @throws UniqueConstraintViolationException
     * @throws BadRequestException
     * @throws LogicException
     */
    public function trigger(Throwable $exception): void
    {
        $error404 = $exception instanceof NotFoundHttpException;

        $mailSent = false;
        if (!$this->isEnabled()) {
            return;
        }
        $enabled404 = !isset($this->config['mails']['send_404']) || false !== $this->config['mails']['send_404'];
        if (!$error404 || $enabled404) {
            if (empty($this->config['mails']['send_only_if_new']) || !$this->isDatabaseLoggingEnabled()) {
                $this->sendMail($exception);
                $mailSent = true;
            }
        }
        $enabledLog404 = !isset($this->config['logging']['log_404']) || false !== $this->config['logging']['log_404'];

        if ($error404 && !$enabledLog404) {
            return;
        }
        if ($this->isFileLoggingEnabled()) {
            $this->log($exception);
        }

        if (!$this->isDatabaseLoggingEnabled()) {
            return;
        }

        $sfNotify = new Notify();
        $controller = $this->getControllerName();

        $sfNotify->setController(TextTruncator::scrub($controller));
        $sfNotify->setExceptionClass($exception::class);
        $sfNotify->setMessage(TextTruncator::scrub($exception->getMessage()));
        $sfNotify->setTraces(TextTruncator::scrub($exception->getTraceAsString()));
        $sfNotify->setRedirectUrl(TextTruncator::scrub(@$_SERVER['REDIRECT_URL'] ? $_SERVER['REDIRECT_URL'] : ''));
        $sfNotify->setRequestUri(TextTruncator::scrub(@$_SERVER['REQUEST_URI'] ? $_SERVER['REQUEST_URI'] : ''));
        $sfNotify->setServerName(TextTruncator::scrub($this->hgabkaUtils->getHost()));
        $sfNotify->setPost(TextTruncator::truncate(TextTruncator::json(SensitiveDataMasker::mask($_POST))));
        $sfNotify->setParams(TextTruncator::truncate(TextTruncator::json(SensitiveDataMasker::mask($_GET))));
        $sfNotify->setCode($exception->getCode());
        $sfNotify->setLine($exception->getLine());
        $sfNotify->setFile(TextTruncator::scrub($exception->getFile()));
        $hash = $this->getHash($sfNotify);
        $sfNotify->setHash($hash);
        $sfNotify->setRequest(TextTruncator::truncate(TextTruncator::json(SensitiveDataMasker::mask($_REQUEST))));

        $old = $this->doctrine->getRepository(Notify::class)->findOneBy(['hash' => $hash]);

        if (!$old) {
            if (!$mailSent && (!$error404 || $enabled404)) {
                $this->sendMail($exception);
            }
        } else {
            $sfNotify = $old;
        }

        $called = null === $sfNotify->getCallNumber() ? 0 : $sfNotify->getCallNumber();
        $sfNotify->setCallNumber($called + 1);

        $em = $this->getEntityManager();

        if ($em->isOpen()) {
            $em->persist($sfNotify);

            $sfNotifyCall = new NotifyCall();
            if (!empty($this->config['logging']['dump_server'])) {
                $sfNotifyCall->setServer(TextTruncator::truncate(TextTruncator::json(@$_SERVER)));
            }
            $sfNotify->addCall($sfNotifyCall);

            $em->persist($sfNotifyCall);
            $em->flush();
        }
    }

    /**
     * @param null|list<string> $recipients who gets the mail; null: the recipients of the notifier configuration
     *
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     * @throws SuspiciousOperationException
     */
    public function sendWarningMail(string $message, string $body, ?string $subject = null, ?array $recipients = null): void
    {
        $mailer = $this->mailer;
        $width = 1200;
        $message = strtr(
            $message,
            [
                '[host]' => $this->hgabkaUtils->getHost(),
                '[redirect_url]' => @$_SERVER['REDIRECT_URL'],
                '[request_uri]' => @$_SERVER['REQUEST_URI'],
            ]
        );

        $body = '
        <!DOCTYPE html>
        <html style="width:' . $width . 'px">
            <head>
                <meta charset="UTF-8" />
                <title>' . $message . '</title>
            </head>
            <body style="width:' . $width . 'px">

        <pre width="' . $width . '" style="max-width:' . $width . 'px;word-wrap: break-word;overflow-wrap: break-word;hyphens: auto;white-space: pre-wrap;">'
        . $body . '</pre></body></html>';

        $fromName = $this->config['mails']['from_name'] ?? 'hgLoggerBundle';
        $fromEmail = $this->config['mails']['from_mail'] ?? 'info@hgnotifier.com';

        $to = null !== $recipients && [] !== $recipients
            ? $recipients
            : (!isset($this->config['mails']['recipients']) ? 'hgabka@gmail.com' : $this->config['mails']['recipients']);

        if (null === $subject) {
            $subject = $this->config['mails']['subject'] ??
                'EXCEPTION on ' . $this->hgabkaUtils->getHost() . '!!! - ' . @$_SERVER['REDIRECT_URL'] . '-' . @$_SERVER['REQUEST_URI'];
        }

        $subject = strtr(
            $subject,
            [
                '[host]' => $this->hgabkaUtils->getHost(),
                '[redirect_url]' => @$_SERVER['REDIRECT_URL'],
                '[request_uri]' => @$_SERVER['REQUEST_URI'],
            ]
        );

        $mail = new Email();
        $mail->subject($subject);
        $mail->from(new Address($fromEmail, $fromName));
        if (!is_array($to)) {
            $to = [$to];
        }
        $to = Address::createArray($to);

        $mail->to(...$to);
        $mail->html($body);
        // The envelope sender defaults to the From address: a foreign domain here (the bounces' address) breaks the
        // SPF alignment, and a strict DMARC policy (p=reject) then rejects the mail
        $mail->returnPath(new Address($this->config['mails']['return_path'] ?? $fromEmail));

        try {
            $mailer->send($mail);
        } catch (TransportExceptionInterface) {
        }
    }

    protected function typeSuits(string $kind): bool
    {
        $logTypeConfig = $this->config['logging']['type'][$this->isDebug ? 'debug' : 'prod'];

        return in_array($logTypeConfig, ['both', $kind], true);
    }

    protected function log(Throwable $exception): void
    {
        if (!$this->isLoggingEnabled()) {
            return;
        }
        $controller = $this->getControllerName();

        $message = 'Exception was thrown.' . "\n";
        $message .= '----------------------------------------------------------------------' . "\n\n";
        $message .= 'Message: ' . $exception->getMessage() . "\n";
        $message .= 'File: ' . $exception->getFile() . "\n";
        $message .= 'Line: ' . $exception->getLine() . "\n";
        $message .= 'Code: ' . $exception->getCode() . "\n";
        $message .= 'Class: ' . $exception::class . "\n\n";
        $message .= 'Details: ' . "\n";
        $message .= '- controller: ' . $controller . "\n";
        $message .= '- redirect URL: ' . (@$_SERVER['REDIRECT_URL'] ? $_SERVER['REDIRECT_URL'] : '') . "\n";
        $message .= '- request URI: ' . (@$_SERVER['REQUEST_URI'] ? $_SERVER['REQUEST_URI'] : '') . "\n\n";
        $message .= 'Trace:' . "\n";
        $message .= '- ' . $exception->getTraceAsString() . "\n\n";
        $message .= '***********************************************************************' . "\n\n";

        $this->logger->getLogger()->info($message);
    }

    /**
     * @throws BadRequestException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     * @throws SuspiciousOperationException
     */
    protected function sendMail(Throwable $exception): void
    {
        if (!$this->isMailSendingEnabled()) {
            return;
        }

        $controller = $this->getControllerName();

        $message = $exception->getMessage();

        $body = 'REDIRECT_URL:' . @$_SERVER['REDIRECT_URL'] . '<br>';
        $body .= 'REQUEST_URI:' . @$_SERVER['REQUEST_URI'] . '<br>';
        $body .= ('<br />Exception message: <br /><br /><p style="font-size:18px;font-weight:bold;display:block;max-width:100%;word-wrap: break-word;overflow-wrap: break-word;hyphens: auto;">' . $message . '</p><br />') . '<br>';
        $body .= 'File: ' . $exception->getFile() . '<br />';
        $body .= 'Line: ' . $exception->getLine() . '<br />';
        $body .= 'Code: ' . $exception->getCode() . '<br />';
        $body .= 'Class: ' . $exception::class . '<br /><br />';
        $body .= '<ul><li>' . implode('</li><li>', $this->getTraceArray($exception)) . '</li></ul><br>';
        $body .= ('Controller: ' . $controller . '<br>');

        $req = $this->requestStack->getCurrentRequest();
        if ($req) {
            $pars = array_merge($req->request->all(), $req->query->all());
            foreach ($pars as $key => $data) {
                if (is_object($data)) {
                    unset($pars[$key]);
                }
            }
        } else {
            $pars = $_REQUEST;
        }
        $body .= ('<br>Paraméterek:<br>' . var_export(SensitiveDataMasker::mask($pars), true));

        if (!empty($this->config['mails']['dump_server'])) {
            $body .= '<br>SERVER:<br>' . var_export(@$_SERVER, true);
        }

        $this->sendWarningMail($message, $body);
    }

    /**
     * The controller of the request as text: a route may give it as a string, as [class or object, method] or as an object.
     *
     * @throws BadRequestException
     */
    protected function getControllerName(): string
    {
        $controller = $this->getMasterRequest()?->attributes->get('_controller');
        if (is_array($controller) && isset($controller[0], $controller[1])) {
            [$target, $method] = $controller;

            return (is_object($target) ? $target::class : (string) $target) . '::' . $method;
        }
        if (is_object($controller)) {
            return $controller::class;
        }

        return is_string($controller) ? $controller : '';
    }

    /**
     * @return list<string>
     */
    protected function getTraceArray(Throwable $exception): array
    {
        return explode("\n", $exception->getTraceAsString());
    }

    /**
     * @throws LogicException
     */
    protected function getHash(Notify $notify): string
    {
        return sha1(implode('|', $this->entityToArray($notify)));
    }

    /**
     * @throws LogicException
     *
     * @return array<string, mixed>
     */
    protected function entityToArray(Notify $entity): array
    {
        $md = $this->getEntityManager()->getClassMetadata($entity::class);

        $result = [];
        foreach ($md->getFieldNames() as $field) {
            $result[$field] = $md->getFieldValue($entity, $field);
        }

        return $result;
    }

    /**
     * @throws InvalidArgumentException
     * @throws LogicException
     */
    private function getEntityManager(): EntityManagerInterface
    {
        $em = $this->doctrine->getManager();
        if (!$em instanceof EntityManagerInterface) {
            throw new LogicException('The exception log needs the ORM entity manager');
        }

        return $em;
    }
}
