<?php

declare(strict_types=1);

namespace Breeze\Controller\User;

use Breeze\Controller\BaseController;
use Breeze\Enums\PermissionsEnum;
use Breeze\Service\ProfileServiceInterface;
use Breeze\Util\Error;
use Breeze\Util\ResponseInterface;

class WallController extends BaseController
{
	public const string ACTION_WALL = 'wall';
	public const string ACTION_PROFILE = 'profile';
	public const array SUB_ACTIONS = [
		self::ACTION_WALL,
		self::ACTION_PROFILE,
	];

	public function __construct(
		protected ResponseInterface $response,
		protected ProfileServiceInterface $profileService
	) {
	}

	public function wall(): void
	{
		if (!$this->isAllowedTo(PermissionsEnum::VIEW_GENERAL_WALL)) {
			Error::show('no_access');
		}

		$currentUserInfo = $this->global('user_info');
		$this->profileService->setEditor();

		$this->setContextVars(['page_title' => $this->getText('generalWall')]);
		$this->appendLinktree(
			$this->global('scripturl') . '?action=' . self::ACTION_WALL,
			$this->getText('generalWall'),
		);

		$this->render(__FUNCTION__);
		$this->profileService->loadComponents($currentUserInfo['id']);
	}

	public function profile(): void
	{
		$profileId = intval($this->getRequest('u', 0));
		$buddiesData = [];

		if (empty($profileId)) {
			Error::show('no_valid_action');
		}
		$memberContext = $this->profileService->loadUsersInfo([$profileId]);
		if (empty($memberContext) || empty($memberContext[$profileId])) {
			Error::show('no_valid_action');
		}
		if ($memberContext[$profileId]['is_banned'] && !$this->isAllowedTo(PermissionsEnum::DELETE_STATUS)) {
			global $smcFunc;
			$request = $smcFunc['db_query']('', '
				SELECT reason, expire_time
				FROM {db_prefix}ban_groups
				WHERE name = {string:username}
				',
				[
					'username' => $memberContext[$profileId]['name']
				],
			);
			$row = $smcFunc['db_fetch_assoc']($request);
			$smcFunc['db_free_result']($request);
			$banType = empty($row['expire_time']) ? 'permanent' : 'temporary';
			fatal_lang_error(
				"Breeze_error_user_is_banned_$banType",
				false,
				[$row['reason']],
			);
		}

		$profileSettings = $this->profileService->getUserSettings($profileId);
		$currentUserInfo = $this->profileService->getCurrentUserInfo();
		$profileBuddies = $profileSettings->getBuddies();

		if (!$this->profileService->isAllowedToSeePage($profileSettings, $profileId, $currentUserInfo['id'])) {
			Error::show('no_access');
		}

		if ($profileSettings->getEnableBuddiesTab() !== 0 && $profileBuddies !== []) {
			$buddiesData = $this->profileService->loadUsersInfo($profileBuddies);
		}

		$this->profileService->setEditor();

		// DUMB change: display the summary above wall
		require_once __DIR__ . '/../../../Profile-View.php';
		summary($profileId);

		$this->render(__FUNCTION__, [
			'profileSettings' => $profileSettings,
			'buddiesData' => $buddiesData,
		]);

		$this->profileService->loadComponents($profileId);
	}

	public function getActionVarName():string
	{
			return 'action';
	}

	public function getSubActions(): array
	{
		return self::SUB_ACTIONS;
	}

	public function getMainAction(): string
	{
		return self::ACTION_WALL;
	}

	public function getActionName(): string
	{
		return self::ACTION_WALL;
	}
}
