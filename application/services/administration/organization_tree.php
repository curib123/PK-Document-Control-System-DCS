<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Members are keyed by ID and read in sibling order. NULL means top level. */
final class Organization_tree
{
    public static function validate(array $members): void
    {
        $checked = [];
        foreach ($members as $id => $member) {
            $path = [];
            for ($at = $id; $at !== NULL && !isset($checked[$at]); $at = $members[$at]['manager_id']) {
                if (!isset($members[$at])) throw new DomainException('Choose an existing manager.');
                if (isset($path[$at]))
                    throw new DomainException('A member cannot report to themselves or to someone in their own branch.');
                $path[$at] = TRUE;
            }
            $checked += $path;
        }
    }

    /** Return just the rows whose parent or position changes, including promoted reports. */
    public static function changes(array $members, int $id, ?int $manager, ?int $before, bool $remove): array
    {
        if (!isset($members[$id])) throw new DomainException('This member is unavailable.');
        $oldParent = $members[$id]['manager_id'];
        $siblings = [];
        foreach ($members as $memberId => $member)
            $siblings[$member['manager_id'] ?? 0][] = $memberId;

        $oldIndex = array_search($id, $siblings[$oldParent ?? 0], TRUE);
        // A removed manager's direct reports take their place. Deeper branches stay intact.
        array_splice($siblings[$oldParent ?? 0], $oldIndex, 1, $remove ? ($siblings[$id] ?? []) : []);
        if ($remove) {
            unset($members[$id], $siblings[$id]);
        } else {
            $target = $manager ?? 0;
            $siblings[$target] ??= [];
            $index = $before === NULL ? count($siblings[$target]) : array_search($before, $siblings[$target], TRUE);
            if ($index === FALSE) throw new DomainException('Choose a position under the selected manager.');
            array_splice($siblings[$target], $index, 0, [$id]);
        }

        $changes = [];
        foreach ($siblings as $parent => $ids) {
            foreach ($ids as $i => $memberId) {
                $row = &$members[$memberId];
                if ($row['manager_id'] !== ($parent ?: NULL) || $row['sort_order'] !== $i + 1) {
                    $row['manager_id'] = $parent ?: NULL;
                    $row['sort_order'] = $i + 1;
                    $changes[] = ['id'=>$memberId, 'manager_id'=>$row['manager_id'], 'sort_order'=>$i + 1];
                }
                unset($row);
            }
        }
        self::validate($members);
        return $changes;
    }
}
