<?php declare(strict_types=1);

/***********************************************************************
 * This file is part of Base3Tools for BASE3 Framework.
 *
 * Base3Tools collects reusable services and utilities for BASE3 projects.
 * It includes file helpers, desktop abstractions and messaging utilities.
 * Search, observation and miscellaneous tools are available as modules.
 *
 * Developed by Daniel Dahme
 * Licensed under GPL-3.0
 * https://www.gnu.org/licenses/gpl-3.0.en.html
 *
 * https://base3.de
 * https://github.com/ddbase3/Base3Tools
 **********************************************************************/

namespace Base3\Base3Tools\Mailer\Full;

use Base3\Core\ServiceLocator;
use Base3\Base3Tools\Mailer\Api\IMailer;

use PHPMailer\PHPMailer\PHPMailer;
use Base3\CoreFoundation\Api\ICheck;

class FullMailer implements IMailer, ICheck {

	private $servicelocator;

	private $mailer = "smtp";
	private $smtpauth = true;
	private $host = "localhost";
	private $port = 25;
	private $user = "";
	private $pass = "";
	private $secure = "tls";
	private $from = "";
	private $fromname = "";

	public $debug = "";

	public function __construct($cnf = null) {

		$this->servicelocator = ServiceLocator::getInstance();

		if ($cnf == null) {
			$configuration = $this->servicelocator->get('configuration');
			if ($configuration != null ) $cnf = $configuration->get('mailer');
		}

		if ($cnf == null || !is_array($cnf)) return;
		if (isset($cnf["mailer"])) $this->mailer = $cnf["mailer"];
		if (isset($cnf["smtpauth"])) $this->smtpauth = $cnf["smtpauth"];
		if (isset($cnf["host"])) $this->host = $cnf["host"];
		if (isset($cnf["port"])) $this->port = $cnf["port"];
		if (isset($cnf["user"])) $this->user = $cnf["user"];
		if (isset($cnf["pass"])) $this->pass = $cnf["pass"];
		if (isset($cnf["secure"])) $this->secure = strtolower((string)$cnf["secure"]);
		if (isset($cnf["from"])) $this->from = $cnf["from"];
		if (isset($cnf["fromname"])) $this->fromname = $cnf["fromname"];
	}

	// Implementation of IMailer

	public function isMail() {
		$this->mailer = "mail";
	}

	public function isSmtp() {
		$this->mailer = "smtp";
	}

	public function setSmtpAuth($smtpauth) {
		$this->smtpauth = !!$smtpauth;
	}

	public function setHost($host) {
		$this->host = $host;
	}

	public function setPort($port = 25) {
		$this->port = $port;
	}

	public function setCredentials($user, $pass) {
		$this->user = $user;
		$this->pass = $pass;
	}

	/** Send an IMail through Composer PHPMailer. No SMTP transcript or message body is retained. */
	public function send($mail) {
		$this->debug = '';
		if (!class_exists(PHPMailer::class)) {
			$this->debug = 'PHPMailer is not installed.';
			return false;
		}
		try {
			$phpmailer = $this->createMailer();
			$data = $mail->getData();
			$from = $data['from'] ?? ['email'=>$this->from,'name'=>$this->fromname];
			$phpmailer->setFrom((string)$from['email'], (string)($from['name'] ?? ''));
			if ($data['replyto'] !== null) $phpmailer->addReplyTo($data['replyto']['email'], (string)($data['replyto']['name'] ?? ''));
			foreach (['to'=>'addAddress','cc'=>'addCC','bcc'=>'addBCC'] as $type => $method)
				foreach ($data[$type] as $entry) $phpmailer->$method($entry['email'], (string)($entry['name'] ?? ''));
			foreach ($data['attachmentstring'] as $entry) $phpmailer->addStringAttachment($entry['string'], $entry['filename']);
			foreach ($data['attachmentfile'] as $entry) $phpmailer->addAttachment($entry['path'], (string)($entry['filename'] ?? ''));
			foreach ($data['embeddedstring'] as $entry) $phpmailer->addStringEmbeddedImage($entry['string'], $entry['cid'], (string)($entry['filename'] ?? ''));
			foreach ($data['embeddedfile'] as $entry) $phpmailer->addEmbeddedImage($entry['path'], $entry['cid'], (string)($entry['filename'] ?? ''));
			$phpmailer->Subject = $data['subject'];
			$phpmailer->isHTML($data['html'] !== '');
			$phpmailer->Body = $data['html'] !== '' ? $data['html'] : $data['text'];
			if ($data['html'] !== '') $phpmailer->AltBody = $data['text'];
			return $phpmailer->send();
		} catch (\Throwable $exception) {
			$this->debug = 'Mail delivery failed.';
			return false;
		}
	}

	protected function createMailer(): PHPMailer {
		$mail = new PHPMailer(true);
		$mail->CharSet = 'UTF-8';
		$mail->Encoding = 'base64';
		$mail->SMTPDebug = 0;
		if ($this->mailer === 'mail') {
			$mail->isMail();
		} elseif ($this->mailer === 'smtp') {
			$mail->isSMTP();
			$mail->Host = (string)$this->host;
			$mail->Port = (int)$this->port;
			$mail->SMTPAuth = (bool)$this->smtpauth;
			$mail->Username = (string)$this->user;
			$mail->Password = (string)$this->pass;
			$mail->SMTPSecure = match ($this->secure) {
				'tls','starttls' => PHPMailer::ENCRYPTION_STARTTLS,
				'ssl','smtps' => PHPMailer::ENCRYPTION_SMTPS,
				'' => '',
				default => throw new \InvalidArgumentException('Unsupported SMTP encryption.')
			};
			if ($mail->SMTPAuth && $mail->SMTPSecure === '') throw new \InvalidArgumentException('SMTP authentication requires encryption.');
		} else throw new \InvalidArgumentException('Unsupported mail mode.');
		return $mail;
	}

	// Implementation of ICheck

	public function checkDependencies() {
		return array(
			"depending_services" => $this->servicelocator->get('configuration') == null ? "Fail" : "Ok"
		);
	}

}
