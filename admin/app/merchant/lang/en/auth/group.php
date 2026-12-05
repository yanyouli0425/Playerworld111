<?php
return [
    'name'                                                                                                                => 'Group Name',
    'Please select rules'                                                                                                 => 'Please select permissions',
    'Super administrator'                                                                                                 => 'Super administrator',
    'No permission'                                                                                                       => 'No permission',
    'You cannot modify your own management group!'                                                                        => 'You cannot modify your own management group!',
    'You need to have all permissions of this group to operate this group~'                                               => 'You need to have all permissions of this group to operate this group~',
    'You need to have all the permissions of the group and have additional permissions before you can operate the group~' => 'You need to have all the permissions of the group and have additional permissions before you can operate the group~',
    'Role group has all your rights, please contact the upper administrator to add or do not need to add!'                => 'Role group has all your rights, please contact the upper administrator to add or do not need to add!',
    'The group permission node exceeds the range that can be allocated'                                                   => 'The group permission node exceeds the range that can be allocated, please refresh and try again~',
    'Remark lang'                                                                                                         => 'For system security, the hierarchical relationship of role groups is for reference only. The actual hierarchical division of the system is determined by the `number of permissions`. The permission nodes of two administrators: the same is considered as `peer`, and inclusion with additional permissions is considered as `superior`. Peers cannot manage peers, and superiors can assign permission nodes they own to subordinates; if there are special circumstances where administrators need to be transferred to `superior`, a virtual permission node can be created',
];
