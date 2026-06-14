<?php


namespace CMS\AdminModule\Presenters;

use CMS\AdminModule\Grids\ReservationGrid;
use CMS\Model\ReservationManager;
use CMS\Model\CatalogueManager;
use CMS\Model\SystemSettingsManager;
use Nette\Application\UI\Form;
use Nette\Utils\DateTime;
use Nette\Mail\Message;
use Nette\Mail\SendmailMailer;

/**
 * Class ReservationPresenter
 * @package CMS\AdminModule\Presenters
 */
class ReservationPresenter extends SecuredPresenter
{

	/** @var  ReservationManager @inject */
	public $reservations;

	/** @var  CatalogueManager @inject */
	public $catalogue;

	/** @var  SystemSettingsManager @inject */
	public $systemSettings;

	/** @var  \CMS\AdminModule\Forms\IReservationFormFactory @inject */
	public $reservationFormFactory;

	/** @var \CMS\Model\MailSender @inject */
	public $mailSender;
	

	public function renderNew()
	{
		$this->renderLocaleSwitcher();
	}


	/**
	 * @param $id
	 */
	public function renderEdit($id)
	{
		$reservation = $this->reservations->findOneBy(['id' => $id]);

		if ( !$reservation ) {
			$this->flashMessage('Tato rezervace neexistuje!', 'danger');
			$this->redirect('Reservation:default');
		}

		$reservationArray = $reservation->toArray();
		$reservationArray['date'] = new DateTime($reservation['date']);
		$reservationArray['date'] = $reservationArray['date']->format('j.n.Y');

		$this['reservationForm']->setDefaults($reservationArray);

		$this->template->reservation = $reservation;
		$this->template->favorites = $this->getFavorites($reservation);
		$this->renderLocaleSwitcher();
	}

	public function getFavorites($reservation)
	{
		$favorites = [];
		if ( $reservation->favorites ) {
			foreach ( json_decode($reservation->favorite_products) as $productID ) {
				$product = $this->catalogue->findOneBy(['id' => $productID]);

				if ( !$product ) {
					continue;
				}

				$favorites[] = $product;
			}
		}

		return $favorites;
	}

	/**
	 * @return \CMS\AdminModule\Forms\ReservationForm
	 */
	protected function createComponentReservationForm()
	{
		$form = $this->reservationFormFactory->create();

		if ( $this->action === 'new' )
			$form->onSuccess[] = $this->reservationFormSubmitted;
		else if ( $this->action === 'edit' )
			$form->onSuccess[] = $this->editReservationFormSubmitted;

		return $form;
	}

	/**
	 * @param Form $form
	 * @throws \Nette\Application\BadRequestException
	 */
	public function reservationFormSubmitted(Form $form)
	{
		$values = $form->getValues();

		$values['date'] = DateTime::createFromFormat('j.n.Y', $values['date']);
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

		$this->reservations->createRow((array) $values);

		$this->flashMessage('Rezervace byla úspěšně vytvořena.', 'success');
		$this->redirect('Reservation:default');
	}

	/**
	 * @param Form $form
	 */
	public function editReservationFormSubmitted(Form $form)
	{
		$values = $form->getValues();

		$id = $this->getParameter('id');
		$values['id'] = $id;

		$values['date'] = DateTime::createFromFormat('j.n.Y', $values['date']);
		$values['date']->setTime(0, 0, 0);

		$reservationExists = $this->reservations
			->findAll()
			->where('date', $values['date'])
			->where('time', $values['time'])
			->where('id <> ?', $id)
			->fetch();

		if ( $reservationExists ) {
			$form->addError('Rezervace na tento termín je již obsazena.');
			return;
		}

		$reservation = $this->reservations->findOneBy(['id' => $id]);
		$oldState = $reservation->state;

		$reservation->update((array) $values);

		if ( $oldState == ReservationManager::STATE_NEW && $values['state'] == ReservationManager::STATE_APPROVED ) {
			$template = $this->createTemplate();
			$template->setFile(__DIR__ . '/../templates/mails/approvedReservation.latte');
			$template->reservation = $reservation;
			$template->favorites = $this->getFavorites($reservation);

			$from = $this->systemSettings->getAdminSender();
			$mail = new Message();
			$mail->setFrom($from)
				->addTo($reservation->email)
				->setSubject('Schválení rezervace na webu TyANO.cz')
				->setHtmlBody($template);

			$this->mailSender->send($mail);
		}

		$this->flashMessage('Rezervace byla úspěšně upravena.', 'success');
		$this->redirect('Reservation:default');
	}

	/**
	 * @return ReservationGrid
	 */
	protected function createComponentReservationGrid()
	{
		return new ReservationGrid($this->reservations);
	}
}
