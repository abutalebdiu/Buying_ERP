<?php

namespace App\Notify;
use App\Notify\NotifyProcess;
use App\Notify\Notifiable;
use Mailjet\Client;
use Mailjet\Resources;
use Exception;
use SendGrid;
use SendGrid\Mail\Mail;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email as MimeEmail;

class Email extends NotifyProcess implements Notifiable{

    /**
    * Email of receiver
    *
    * @var string
    */
	public $email;

    /**
    * Assign value to properties
    *
    * @return void
    */
	public function __construct(){
		$this->statusField = 'email_status';
		$this->body = 'email_body';
		$this->globalTemplate = 'email_template';
		$this->notifyConfig = 'mail_config';

	}

    /**
    * Send notification
    *
    * @return void|bool
    */
	public function send(){
		//get message from parent
		$message = $this->getMessage();
		if ($this->setting->en && $message) {
			//Send mail
			$methodName = $this->setting->mail_config->name;
			
			$method = $this->mailMethods($methodName);
			try{
				$this->$method();
				$this->createLog('email');
			}catch(\Throwable $e){
				$this->createErrorLog($e->getMessage());
				session()->flash('mail_error',$e->getMessage());
			}
		}

	}

    /**
    * Get the method name
    *
    * @return string
    */
	protected function mailMethods($name){
		$methods = [
			'php'=>'sendPhpMail',
			'smtp'=>'sendSmtpMail',
			'sendgrid'=>'sendSendGridMail',
			'mailjet'=>'sendMailjetMail',
		];
		return $methods[$name];
	}

	protected function sendPhpMail(){
		$general = $this->setting;
		$headers = "From: $general->site_name <$general->email_from> \r\n";
	    $headers .= "Reply-To: $general->site_name <$general->email_from> \r\n";
	    $headers .= "MIME-Version: 1.0\r\n";
	    $headers .= "Content-Type: text/html; charset=utf-8\r\n";
	    @mail($this->email, $this->subject, $this->finalMessage, $headers);
	}

	// Symfony Mailer ships with Laravel; the PHPMailer this used to call was never installed.
	protected function sendSmtpMail(){
		$general = $this->setting;
		$config = $general->mail_config;

		$ssl = $config->enc == 'ssl';
		$transport = new EsmtpTransport($config->host, (int) $config->port, $ssl);
		if (!$ssl) {
			$transport->setRequireTls(true); // never send the password unencrypted
		}
		$transport->setUsername($config->username);
		$transport->setPassword($config->password);
		$transport->getStream()->setTimeout(20);

		$from = new Address($general->email_from, (string) $general->site_name);
		$mail = (new MimeEmail())
			->from($from)
			->replyTo($from)
			->to(new Address($this->email, (string) $this->receiverName))
			->subject((string) $this->subject)
			->html($this->finalMessage);

		(new Mailer($transport))->send($mail);
	}

	protected function sendSendGridMail(){
		$general = $this->setting;
		$sendgridMail = new Mail();
	    $sendgridMail->setFrom($general->email_from, $general->site_name);
	    $sendgridMail->setSubject($this->subject);
	    $sendgridMail->addTo($this->email, $this->receiverName);
	    $sendgridMail->addContent("text/html", $this->finalMessage);
	    $sendgrid = new SendGrid($general->mail_config->appkey);
	    $response = $sendgrid->send($sendgridMail);
	    if($response->statusCode() != 202){
	    	throw new Exception(json_decode($response->body())->errors[0]->message);

	    }
	}

	protected function sendMailjetMail()
	{
		$general = $this->setting;
	    $mj = new Client($general->mail_config->public_key, $general->mail_config->secret_key, true, ['version' => 'v3.1']);
	    $body = [
	        'Messages' => [
	            [
	                'From' => [
	                    'Email' => $general->email_from,
	                    'Name' => $general->site_name,
	                ],
	                'To' => [
	                    [
	                        'Email' => $this->email,
	                        'Name' => $this->receiverName,
	                    ]
	                ],
	                'Subject' => $this->subject,
	                'TextPart' => "",
	                'HTMLPart' => $this->finalMessage,
	            ]
	        ]
	    ];
	    $response = $mj->post(Resources::$Email, ['body' => $body]);
	}

    /**
    * Configure some properties
    *
    * @return void
    */
	public function prevConfiguration(){
		if ($this->user) {
			$this->email = $this->user->email;
			$this->receiverName = $this->user->fullname;
		}
		$this->toAddress = $this->email;
	}
}
