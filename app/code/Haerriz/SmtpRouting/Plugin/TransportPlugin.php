<?php

namespace Haerriz\SmtpRouting\Plugin;

use Laminas\Mail\Message;
use Laminas\Mail\Transport\Smtp;
use Laminas\Mail\Transport\SmtpOptions;
use Magento\Email\Model\Transport;
use Magento\Framework\App\DeploymentConfig;
use Psr\Log\LoggerInterface;

class TransportPlugin
{
    protected $deploymentConfig;
    protected $logger;

    public function __construct(DeploymentConfig $deploymentConfig, LoggerInterface $logger)
    {
        $this->deploymentConfig = $deploymentConfig;
        $this->logger = $logger;
    }

    public function aroundSendMessage(Transport $subject, callable $proceed)
    {
        try {
            $message = Message::fromString($subject->getMessage()->getRawMessage())->setEncoding('utf-8');
            $from = $message->getFrom();
            $from->rewind();
            $address = $from->current();
            $email = $address ? $address->getEmail() : null;
            $mapping = $this->deploymentConfig->get('smtp_mapping', []);
            $password = is_string($email) && is_array($mapping) ? ($mapping[$email] ?? null) : null;

            if (is_string($password) && $password !== '') {
                $options = new SmtpOptions([
                    'name' => 'localhost',
                    'host' => 'smtp.hostinger.com',
                    'port' => 465,
                    'connection_class' => 'login',
                    'connection_config' => [
                        'username' => $email,
                        'password' => $password,
                        'ssl' => 'ssl',
                    ],
                ]);

                $transport = new Smtp();
                $transport->setOptions($options);
                $transport->send($message);
                return;
            }
        } catch (\Exception $error) {
            $this->logger->warning('Sender-specific SMTP delivery failed. Trying the configured Magento transport.', [
                'exception_type' => get_class($error),
            ]);
        }

        // Magento uses its protected system SMTP settings for the default mailbox.
        return $proceed();
    }
}
