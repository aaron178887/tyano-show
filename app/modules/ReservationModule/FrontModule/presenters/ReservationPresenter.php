<?php

namespace CMS\FrontModule\Presenters;

use CMS\Model\ReservationManager;
use Nifty\Form\Form;
use Nette\Utils\DateTime;
use Nette\Mail\SendmailMailer;
use Nette\Mail\Message;
use Tracy\Debugger;

/**
 * Class ReservationPresenter
 * @package CMS\FrontModule\Presenters
 */
class ReservationPresenter extends BasePresenter
{

	/** @var ReservationManager @inject */
	public $reservations;

	/** @var @persistent */
	public $month = null;

	/** @var @persistent */
	public $year = null;

	/** @var @persistent */
	public $week = null;

	/** @var array */
	public $days = [1 => 'Pondělí', 'Úterý', 'Středa', 'Čtvrtek', 'Pátek', 'Sobota', 'Neděle'];

	/**
	 * @param null $id
	 * @throws \Nette\Application\BadRequestException
	 */
	public function renderDefault($id = null)
	{
		if ( !$this->year ) {
			$this->year = date('Y');
		}

		if ( !$this->month ) {
			$this->month = date('n');
		}

		$this->template->selectedYear = $this->year;
		$this->template->selectedMonth = $this->month;

		$currentYear = date('Y');
		$years = [$currentYear, $currentYear + 1];
		$this->template->years = array_combine($years, $years);

		$months = [1 => 'Leden', 'Únor', 'Březen', 'Duben', 'Květen', 'Červen', 'Červenec', 'Srpen', 'Září', 'Říjen', 'Listopad', 'Prosinec'];
		$this->template->months = $months;

		if ( !$this->week ) {
			$startOfWeek = new DateTime('Monday this week');
			$this->week = $startOfWeek->format('W');
		}

		$this->template->week = $this->week;

		$from = new DateTime();
		$from->setISODate($this->year, $this->week);
		$from->setTime(0, 0, 0);

		$this->template->from = $from;

		$to = clone $from;
		$to->modify('+ 6 days');
		$to->setTime(23, 59, 59);

		$reservations = $this->reservations->findAll()
			->where('date >= ?', $from)
			->where('date <= ?', $to)
			->order('date ASC')
			->fetchAssoc('date|time');

		$this->template->reservations = $reservations;
	}

	public function handleDateChange($year, $month)
	{
		$this->year = $year;
		$this->month = $month;

		$dt = DateTime::createFromFormat('j.n.Y', '1.' . $this->month . '.' . $this->year);
		$this->week = $dt->format('W');

		$this->redrawControl('booking');
		$this->redrawControl('calendar-form');
	}

	public function handleWeekChange($week)
	{
		$this->week = $week;

		$selectedDate = new DateTime();
		$selectedDate->setISODate($this->year, $this->week, 1);

		$this->year = $selectedDate->format('Y');
		$this->month = $selectedDate->format('n');
		$this->week = $selectedDate->format('W');

		$this->redrawControl('booking');
		$this->redrawControl('calendar-form');
	}

	public function getReservationClass($dayReservations, $time)
	{
		if ( $dayReservations && isset($dayReservations[$time]) ) {
			$reservation = $dayReservations[$time];
		}
		else {
			return '';
		}

		if ( $reservation['state'] === ReservationManager::STATE_APPROVED )
			return 'bookingDay_time__booked';
		else
			return 'bookingDay_time__unconfirmed';
	}

	protected function createComponentReservationForm()
	{
		$form = new Form;

		$form->addText('name', 'Jméno')
			->setRequired(true)
			->addRule(Form::FILLED, 'Zadejte Vaše jméno');

		$form->addText('phone', 'Telefon')
			->setRequired(true)
			->addRule(Form::FILLED, 'Zadejte Váš telefon');

		$form->addText('email', 'E-mail')
			->setRequired(true)
			->addRule(FORM::EMAIL, 'Zadaný e-mail nemá správný formát e-mailové adresy.');

		$form->addText('date')
			->setRequired('Zvolte den termínu.');

		$form->addSelect('time', 'Zvolte čas termínu.', ReservationManager::$times);

		$form->addTextArea('message', 'Váš vzkaz');

		$form->addText('antispam', "Vyplňte 'nospam'")
			->setRequired("Vyplňte 'nospam'")
			->addRule(Form::EQUAL, "Vyplňte 'nospam'", 'nospam');

        $form->addCheckbox('data')
            ->setOmitted()
			->addRule(Form::FILLED, 'Musíte souhlasit se zpracováním osobních údajů.');

		$form->addCheckbox('favorites');

		$form->addSubmit('send', 'Odeslat');

		$form->onSuccess[] = $this->reservationFormSubmitted;

		return $form;
	}

	public function reservationFormSubmitted($form)
	{
		$values = $form->getValues();

		unset($values['antispam']);
		
		$values['date'] = DateTime::createFromFormat('j. n. Y', $values['date']);
		$values['date']->setTime(0, 0, 0);

		$reservationExists = $this->reservations
			->findAll()
			->where('date', $values['date'])
			->where('time', $values['time'])
			->fetch();

		if ( $reservationExists ) {
			$form->addError('Rezervace na tento termín je již obsazena.');
			return;
		}

		$dt = clone $values['date'];
		$h = ReservationManager::$fromHour[$values['time']];
		$dt->setTime($h, 0, 0);

		if ( $dt < new DateTime() ) {
			$form->addError('Nelze vytvořit rezervaci do minulosti.');
			return;
		}

		$values['state'] = ReservationManager::STATE_NEW;
		$values['favorite_products'] = json_encode($this->favoritesSection->products);
		$reservation = $this->reservations->createRow((array) $values);

		$template = $this->createTemplate();
		$template->setFile(__DIR__ . '/../templates/mails/reservation.latte');
		$template->reservation = $reservation;

		$favorites = [];
		if ( $values['favorites'] ) {
			foreach ( $this->favoritesSection->products as $productID ) {
				$product = $this->catalogue->findOneBy(['id' => $productID]);

				if ( !$product ) {
					continue;
				}

				$favorites[] = $product;
			}
		}
		$template->favorites = $favorites;


        $from = $this->systemSettings->getAdminSender();
		$mail = new Message();
		$mail->setFrom($from)
			->addTo($values['email'])
			->addBcc($from)
			//->addBcc('info@webovky123.cz')
			->setSubject('Přijetí rezervace na webu TyANO.cz')
			->setHtmlBody($template);

		$this->mailSender->send($mail);
		$this->smartEmailingSubscriber->send("reservation", $values["email"], $values["name"]);

		$this->flashMessage('Rezervace byla úspěšně vytvořena.', 'reservation-form');
		$this->redirect('this');
	}

}
