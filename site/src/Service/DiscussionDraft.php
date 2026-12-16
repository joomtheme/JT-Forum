<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Site\Service;

use JoomlaTR\Component\JtForum\Administrator\Helper\SupportFields;
use Joomla\Session\SessionInterface;
use JoomlaTR\Component\JtForum\Administrator\Helper\MessageHtml;

\defined('_JEXEC') or die;

/** A short-lived handoff across the validation redirect. Never store uploads or tokens. */
final class DiscussionDraft
{
    private const KEY = 'com_jtforum.drafts';

    public static function save(SessionInterface $session, int $user, int $topic, int $category, int $edit, array $data): string
    {
        $key = bin2hex(random_bytes(16));
        $title = is_string($data['title'] ?? null) ? mb_substr($data['title'], 0, 180, 'UTF-8') : '';
        $alias = is_string($data['alias'] ?? null) ? mb_substr($data['alias'], 0, 180, 'UTF-8') : '';
        $body = is_string($data['body'] ?? null) ? mb_strcut($data['body'], 0, 60000, 'UTF-8') : '';
        try {
            $body = MessageHtml::sanitize($body);
        } catch (\InvalidArgumentException) {
            $body = '';
        }
        $tags = [];
        foreach (array_slice((array) ($data['tags'] ?? []), 0, 5) as $tag) {
            if (is_scalar($tag) && ctype_digit((string) $tag)) {
                $tags[] = (int) $tag;
            }
        }

		$support = SupportFields::draft((array) ($data['support'] ?? []));

        // Bound session storage while allowing independent tabs.
        $drafts = array_slice($session->get(self::KEY, []), -2, null, true);
        $drafts[$key] = [
            'context' => [$user, $topic, $category, $edit],
            'expires' => time() + 300,
			'fields' => compact('title', 'alias', 'body', 'tags', 'support'),
        ];
        $session->set(self::KEY, $drafts);

        return $key;
    }

    public static function take(SessionInterface $session, string $key, int $user, int $topic, int $category, int $edit): ?array
    {
        $drafts = $session->get(self::KEY, []);
        $draft = $drafts[$key] ?? null;
        if (!$draft || $draft['context'] !== [$user, $topic, $category, $edit]) {
            return null;
        }

        unset($drafts[$key]);
        $session->set(self::KEY, $drafts);

        return $draft['expires'] >= time() ? $draft['fields'] : null;
    }
}
