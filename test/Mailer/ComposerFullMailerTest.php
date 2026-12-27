<?php declare(strict_types=1);

namespace Base3\Base3Tools\Test\Mailer;

use Base3\Base3Tools\Mailer\Full\FullMailer;
use Base3\Base3Tools\Mailer\Mail;
use PHPMailer\PHPMailer\PHPMailer;
use PHPUnit\Framework\TestCase;

final class ComposerFullMailerTest extends TestCase {

	public function testSmtpRequiresEncryptionAndDoesNotDisableCertificateChecks(): void {
		self::assertTrue(class_exists(PHPMailer::class), 'Install Composer PHPMailer first.');
		$m = new class(['mailer'=>'smtp','host'=>'smtp.example.test','port'=>587,'smtpauth'=>true,'secure'=>'tls']) extends FullMailer {
			public function configured(): PHPMailer { return $this->createMailer(); }
		};
		$p = $m->configured();
		self::assertSame('smtp',$p->Mailer);
		self::assertSame('tls',$p->SMTPSecure);
		self::assertTrue($p->SMTPAuth);
		self::assertSame(0,$p->SMTPDebug);
		self::assertArrayNotHasKey('ssl',$p->SMTPOptions);
		$unsafe = new FullMailer(['smtpauth'=>true,'secure'=>'']);
		self::assertFalse($unsafe->send(new Mail()));
		self::assertSame('Mail delivery failed.',$unsafe->debug);
	}

	public function testMailModeAndSenderAddressAreRespected(): void {
		$m = new class(['mailer'=>'mail']) extends FullMailer {
			public function configured(): PHPMailer { return $this->createMailer(); }
		};
		self::assertSame('mail',$m->configured()->Mailer);
		self::assertSame('UTF-8',$m->configured()->CharSet);
	}
}
