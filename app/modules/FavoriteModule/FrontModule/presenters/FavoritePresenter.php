<?php

namespace CMS\FrontModule\Presenters;

use Nifty\Form\Form;
use Nette\Mail\SendmailMailer;
use Nette\Mail\Message;
use CMS\Model\FavoriteManager;
use CMS\Model\FavoriteCatalogueManager;
use CMS\Model\CatalogueManager;

/**
 * Class FavoritePresenter
 * @package CMS\FrontModule\Presenters
 */
class FavoritePresenter extends BasePresenter
{
	/** @var CatalogueManager @inject */
	public $catalogue;

	/** @var FavoriteManager @inject */
	public $lists;

	/** @var FavoriteCatalogueManager @inject */
	public $listProducts;

	/** @var  SessionSection */
	protected $favoriteStorage;

	/** @var string */
	protected $path;

	/**
	 *
	 * @param null|int $id
	 * @return void
	 */
	public function actionDefault($id = null)
	{
		$this['submitForm']['email']->setDefaultValue($this->favoritesSection->email);
		$this['submitForm']['name']->setDefaultValue($this->favoritesSection->name);

		$this['saveForm']['email']->setDefaultValue($this->favoritesSection->email);
		$this['saveForm']['name']->setDefaultValue($this->favoritesSection->name);
	}

	/**
	 * @param null|int $id
	 */
	public function renderDefault($id = null)
	{
		$this->template->cataloguePath = $this->context->parameters['moduleParams']['catalogue']['imagesPath'];

		$order = $this->getParameter('order');
		if (!in_array($order, ['rating_count', 'rating_avg'])) {
			$order = 'rating_avg';
		}

		$this->template->order = $order;

		if ($id) {
			$list = $this->lists->findOneBy(['id' => $id]);

			if (!$list) {
				$this->redirect('this', null);
			}

			$this->template->list = $list;

			$this->setView('detail');
		} else {
			$list = null;
			if ($this->favoritesSection->email) {
				$list = $this->lists->findOneBy(['email' => $this->favoritesSection->email]);
			}

			if ($list) {
				$this->template->products = $list->related('favorite_catalogue')->order($order . ' DESC');
				$this->template->saved = true;
			} else {
				$products = $this->catalogue->findAll()->where('id IN ?', $this->favoritesSection->products);
				$this->template->products = $products;
				$this->template->saved = false;
			}
		}
	}

	protected function createComponentSubmitForm()
	{
		$form = new Form;

		$form->addText('name', 'Jméno')
			->setRequired('Zadejte Vaše jméno.');

		$form->addText('email', 'E-mail')
			->setRequired(true)
			->setType('email')
			->addRule(Form::EMAIL, 'Zadejte Váš e-mail.');

		$form->addTextArea('message', 'Zpráva');

		$form->addText('antispam', "Vyplňte 'nospam'")
			->setRequired("Vyplňte 'nospam'")
			->addRule(Form::EQUAL, "Vyplňte 'nospam'", 'nospam');


		$form->addSubmit('send', 'Odeslat');

		$form->onSuccess[] = $this->submitFormSubmitted;

		return $form;
	}

	public function submitFormSubmitted($form)
	{
		$values = $form->getValues();

		unset($values['antispam']);
		
		$list = $this->saveList($values);

		$this->favoritesSection->email = $values['email'];
		$this->favoritesSection->name = $values['name'];

		$httpData = $form->getHttpData();

		$persons = [];
		if (isset($httpData['names']) && isset($httpData['emails']) && count($httpData['names']) && count($httpData['emails'])) {
			foreach ($httpData['names'] as $id => $name) {
				$persons[$id]['name'] = $name;
			}

			foreach ($httpData['emails']  as $id => $email) {
				$persons[$id]['email'] = $email;
			}

			foreach ($persons as $id => $person) {
				if (!isset($person['name']) || !isset($person['email']) || !$person['name'] || !$person['email'])
					unset($persons[$id]);
			}
		}

		if (!count($persons)) {
			$this->flashMessage('Zadejte alespoň jednoho adresáta.', 'favorite-error');
			$this->redirect('this');
		}

		$template = $this->createTemplate();
		$template->setFile(__DIR__ . '/../templates/mails/favorite.latte');
		$template->list = $list;

		$from = $this->systemSettings->getAdminSender();
		$mail = new Message();
		$mail->setFrom($from)
			->addTo($list->email)
			->setSubject('Výběr šatů k hodnocení od ' . $list->name)
			->setHtmlBody($template);

		foreach ($persons as $person) {
			$mail->addBcc($person['email']);
		}

		$this->mailSender->send($mail);

		$this->flashMessage('Výběr byl úspěšně odeslán k hodnocení.', 'favorite-ok');
		$this->redirect('default');
	}

	protected function createComponentRetrieveForm()
	{
		$form = new Form;

		$form->addText('email', 'E-mail')
			->setRequired(true)
			->setType('email')
			->addRule(Form::EMAIL, 'Zadejte Váš e-mail.');

		$form->addSubmit('send', 'Načíst');

		$form->onSuccess[] = $this->retrieveFormSubmitted;

		return $form;
	}

	public function retrieveFormSubmitted($form)
	{
		$values = $form->getValues();

		$list = $this->lists->findOneBy(['email' => $values['email']]);

		if (!$list) {
			$this->flashMessage('Nebyl nalezen žádný seznam pro zvolený e-mail.', 'favorite-error');
			$this->redirect('this');
		}

		$this->favoritesSection->products = [];
		foreach ($list->related('favorite_catalogue') as $favoriteProduct) {
			$this->favoritesSection->products[] = $favoriteProduct->catalogue_id;
		}

		$this->favoritesSection->email = $list->email;
		$this->favoritesSection->name = $list->name;

		$this->flashMessage('Seznam byl úspěšně načten.', 'favorite-ok');
		$this->redirect('this');
	}

	protected function createComponentSaveForm()
	{
		$form = new Form;

		$form->addText('name', 'Jméno')
			->setRequired('Zadejte Vaše jméno.');

		$form->addText('email', 'E-mail')
			->setRequired(true)
			->setType('email')
			->addRule(Form::EMAIL, 'Zadejte Váš e-mail.');

		$form->addSubmit('save', 'Uložit');

		$form->onSuccess[] = $this->saveFormSubmitted;

		return $form;
	}

	public function saveFormSubmitted($form)
	{
		$values = $form->getValues();

		$list = $this->saveList($values);

		$this->favoritesSection->email = $values['email'];
		$this->favoritesSection->name = $values['name'];

		$this->flashMessage('Výběr byl úspěšně uložen.', 'favorite-ok');
		$this->redirect('default');
	}

	protected function createComponentVoteForm()
	{
		$form = new Form;

		$form->addText('name', 'Jméno:')
			->setRequired(true)
			->addRule(Form::FILLED, 'Zadejte Vaše jméno.');

		$form->addText('email', 'E-mail:')
			->setRequired(true)
			->setType('email')
			->addRule(Form::EMAIL, 'Zadejte Váš e-mail.');

		$form->addTextArea('message', 'Váš vzkaz');

		$form->addHidden('votes');

		$form->addSubmit('send', 'Odeslat');

		$form->onSuccess[] = $this->voteFormSubmitted;

		return $form;
	}

	public function voteFormSubmitted($form)
	{
		$values = $form->getValues();

		$list = $this->lists->findOneBy(['id' => $this->getParameter('id')]);

		if (!$list) {
			$this->redirect('this');
		}


		$voteSection = $this->session->getSection('vote');
		$voteSection->setExpiration('28 days');

		$votePairs = explode(';', $values->votes);
		$votes = [];

		foreach ($votePairs as $pair) {
			list($favoriteProductID, $rating) = explode('-', $pair);
			$votes[$favoriteProductID] = $rating;

			$listProduct = $this->listProducts->findOneBy(['id' => $favoriteProductID]);

			if (!$listProduct || $rating < 1 || $rating > 5) {
				$this->redirect('this');
			}

			$count = $listProduct->rating_count;

			$listProduct->update([
				'rating_avg' => ($listProduct->rating_avg * $count + $rating) / ($count + 1),
				'rating_count' => $count + 1,
			]);
			$count++;

			if (isset($voteSection->votes[$listProduct->id])) {
				$previousRating = $voteSection->votes[$listProduct->id];
				if ($previousRating) {
					$listProduct->update([
						'rating_avg' => $count > 1 ? ($listProduct->rating_avg * $count - $previousRating) / ($count - 1) : 0,
						'rating_count' => $count - 1,
					]);
				}
			}

			$voteSection->votes[$listProduct->id] = $rating;
		}

		$template = $this->createTemplate();
		$template->setFile(__DIR__ . '/../templates/mails/vote.latte');
		$template->values = $values;
		$template->listProducts = $list->related('favorite_catalogue');
		$template->votes = $votes;

        $from = $this->systemSettings->getAdminSender();
		$mail = new Message();
		$mail->setFrom($from)
			->addTo($list->email)
			->setSubject('Hodnocení šatů od ' . $values->name . ' na webu TyANO.cz')
			->setHtmlBody($template);

		$this->mailSender->send($mail);

		$this->flashMessage('Zpráva byla úspěšně odeslána.', 'favorite-ok');
		$this->redirect('this#voteForm-section');
	}
}
