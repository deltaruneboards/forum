<?php

function registerAutoloader() {
	spl_autoload_register(function(string $class) {
		global $sourcedir;

		static $classMap = [];
		if (empty($classMap)) {
			$classMap += [
				'ReCaptcha\\' => 'ReCaptcha/',
				'MatthiasMullie\\Minify\\' => 'minify/src/',
				'MatthiasMullie\\PathConverter\\' => 'minify/path-converter/src/',
				'SMF\\Cache\\' => 'Cache/',
			];
			call_integration_hook('integrate_autoload', [&$classMap]);
		}

		foreach ($classMap as $prefix => $dirname) {
			if (!str_starts_with($class, $prefix)) {
				continue;
			}
			$filename = $sourcedir . '/' . $dirname . strtr(substr($class, strlen($prefix)), '\\', '/') . '.php';
			if (file_exists($filename)) {
				require_once($filename);
				return;
			}
		}
	});
}

function dumbActions(&$actionArray) {
	$actionArray['dumbdeploy'] = ['DUMB.php', 'dumbDeploy'];
}

function dumbDeploy() {
	global $deploy_secret, $deploy_ref, $deploy_file;
	if (empty($deploy_secret) || empty($deploy_ref) || empty($deploy_file)) {
		send_http_status(501);
		exit('Deployment not supported');
	}
	if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
		send_http_status(405);
		exit('Method not allowed');
	}
	$header = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
	if (!str_starts_with($header, 'sha256=')) {
		send_http_status(400);
		exit('Missing header');
	}
	$body = file_get_contents('php://input');
	$signature = hash_hmac('sha256', $body, $deploy_secret);
	if (!hash_equals("sha256=$signature", $header)) {
		send_http_status(400);
		exit('Wrong header');
	}
	if (($_SERVER['HTTP_X_GITHUB_EVENT'] ?? '') !== 'push') {
		send_http_status(204);
		exit();
	}
	$parsedBody = json_decode($body, true);
	if ($deploy_ref !== $parsedBody['ref']) {
		send_http_status(204);
		exit();
	}
	if (!touch($deploy_file)) {
		send_http_status(500);
		exit('Failed to create file');
	}
	send_http_status(204);
	exit();
}

function dumbHooks() {
	add_integration_function('integrate_actions', 'dumbActions', false);
}

const TAG_ALIASES = [
	'adv' => 'adventure',
	'ama' => 'ama',
	'ani' => 'animation',
	'com' => 'comic',
	'cross' => 'crossover',
	'dr' => 'deltarune',
	'dis' => 'discussion',
	'fanart' => 'fan-art',
	'fa' => 'fan-art',
	'fanfiction' => 'fan-fiction',
	'ff' => 'fan-fiction',
	'fangames' => 'fan-games',
	'fg' => 'fan-games',
	'fanmusic' => 'fan-music',
	'fm' => 'fan-music',
	'fla' => 'flashing',
	'gal' => 'gallery',
	'gra' => 'graphics',
	'gui' => 'guide',
	'hc' => 'headcanons',
	'mod' => 'modding',
	'mu' => 'music',
	'offtopic' => 'off-topic',
	'oft' => 'off-topic',
	'qu' => 'question',
	'res' => 'resolved',
	'sns' => 'sensitive',
	'ship' => 'shipping',
	'spoiler' => 'spoilers',
	'suggest' => 'suggestion',
	'sug' => 'suggestive',
	'test' => 'testing',
	'thr' => 'theory',
	'todo' => 'to-do',
	'trade' => 'trading',
	'ut' => 'undertale',
	'vid' => 'video',
	'wri' => 'writing',
];

function makeThreadTag($tag, &$extraTags) {
	global $scripturl;
	$tag = htmlspecialchars(strtolower($tag));
	$tag_array = preg_split("/\s+/", $tag, -1, PREG_SPLIT_NO_EMPTY);
	$search = '';
	$extraTags = 'tag';

	foreach($tag_array as $t) {
		if (array_key_exists($t, TAG_ALIASES)) {
			$extraTags = $extraTags . ' tag-'. TAG_ALIASES[$t];
			$search = $search . ' ' . TAG_ALIASES[$t];
		} else {
			$extraTags = $extraTags . ' tag-'.$t;
			$search = $search . ' ' . $t;
		}
	}
	$search = trim($search);
	return '<a class="threadTag ' . $extraTags . '" href="' . $scripturl . '?action=search2;search=' . htmlspecialchars('[' . $search . ']') . '" title="' . $search . '">' . $search . '</a>';
}

function makeThreadTags($title) {
	if (str_contains($title, 'class="threadTag')) {
		return [trim($title), ''];
	}

	$tags = [];
	$tagged = [];
	$extraTags = '';
	preg_match_all('/\[(.*?)\]/', $title, $matches);

	foreach ($matches[1] as $tag) {
		if (!isset($tagged[$tag])) {
			$tagged[$tag] = true;
			$title = str_replace('[' . $tag . ']', '', $title);
			$tags[] = makeThreadTag($tag, $extraTags);
		}
	}

	return [htmlspecialchars(string: trim($title), double_encode: false), implode($tags)];
}

function stripThreadTags($title) {
	$title = makeThreadTags($title);
	return $title[0];
}

function getRecentActivity($start_date = 0, $end_date = 0, $limit = 15) {
	global $smcFunc, $user_info;

	$start_date = $start_date > 0 ? $start_date : 0;
	$end_date = $end_date > 0 ? $end_date : time();

	$request = $smcFunc['db_query']('', '
		SELECT t.id_topic, t.id_member_started, ml.id_msg, mf.icon, mf.subject, ml.id_member, ml.poster_name, ml.poster_time, mem.id_group 
		FROM {db_prefix}topics AS t
		JOIN {db_prefix}messages AS ml ON ml.id_msg = t.id_last_msg
		JOIN {db_prefix}members AS mem ON mem.id_member = ml.id_member
		JOIN {db_prefix}messages AS mf ON mf.id_msg = t.id_first_msg
		LEFT JOIN smf_board_permissions_view bpv ON bpv.id_board = t.id_board AND bpv.id_group = {int:current_group}
		WHERE ml.poster_time BETWEEN {int:start_date} AND {int:end_date}
		' . ($user_info['ignoreusers_hide_posts'] ? ' AND ml.id_member NOT IN ({array_int:ignore_users})' : '') . '
		' . ($user_info['ignoreusers_hide_topics'] ? ' AND t.id_member_started NOT IN ({array_int:ignore_users})' : '') . '
		' . ($user_info['is_admin'] ? '' : '
			AND COALESCE(
				bpv.deny,
				(SELECT deny FROM smf_board_permissions_view bpv2 WHERE bpv2.id_board = t.id_board AND bpv2.id_group = -1),
				1
			) = 0
		') . '
		ORDER BY t.id_last_msg DESC
		LIMIT {int:limit}',
		array(
			'start_date' => $start_date,
			'end_date' => $end_date,
			'limit' => $limit,
			'ignore_users' => !empty($user_info['ignoreusers']) ? $user_info['ignoreusers'] : [-1],
			'current_group' => ($user_info['groups'] ?? [])[0] ?? 0,
		)
	);

	$topics = [];
	foreach ($smcFunc['db_fetch_all']($request) as $row) {
		$topics[$row['id_topic']] = $row;
	}
	return $topics;
}

function profileSpanStart($spanName) {
	global $spanMeasurements;

	if (empty($spanMeasurements)) {
		$spanMeasurements = [];
	}
	$spanMeasurements[$spanName] = [
		'start' => microtime(true)
	];
}

function profileSpanEnd($spanName) {
	global $spanMeasurements;

	if (empty($spanMeasurements) || empty($spanMeasurements[$spanName])) {
		return;
	}

	$spanMeasurements[$spanName]['end'] = microtime(true);
	$spanMeasurements[$spanName]['duration'] = $spanMeasurements[$spanName]['end'] - $spanMeasurements[$spanName]['start'];
}

function profileSpanPrint() {
	global $spanMeasurements;

	if (empty($spanMeasurements)) {
		return;
	}
	echo "\n<!-- Dumb profiling of DUMB:";
	foreach ($spanMeasurements as $name => $data) {
		if (!isset($data['duration'])) {
			continue;
		}
		echo "\nSpan $name took " . round($data['duration'], 3) . " seconds.";
	}
	echo "\n-->";
}
