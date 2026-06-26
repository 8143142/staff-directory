<?php



/**

 * Права доступа по ролям.

 * Директор — полный просмотр. Юрист — удостоверение, исполнительное производство, документы и справки.

 * Бухгалтер — зарплата, договоры, положения по бонусам, ТМЦ, авансы (без личных данных).

 */

class Permissions {

    public const ROLES = [

        'admin'      => 'Администратор',

        'director'   => 'Директор',

        'lawyer'     => 'Юрист',

        'accountant' => 'Бухгалтер',

    ];



    /** Роли только для чтения (интерфейс каталога Huntflow) */

    public const READ_ONLY_ROLES = ['director', 'lawyer', 'accountant', 'viewer'];



    public static function isValidRole(string $role): bool {

        return isset(self::ROLES[$role]) || $role === 'viewer';

    }



    public static function assignableRoles(): array {

        return self::ROLES;

    }



    public static function roleLabel(string $role): string {

        if ($role === 'viewer') {

            return 'Просмотр (устар.)';

        }

        return self::ROLES[$role] ?? $role;

    }



    public static function isReadOnly(?string $role = null): bool {

        $role ??= $_SESSION['role'] ?? '';

        return in_array($role, self::READ_ONLY_ROLES, true);

    }



    /** Полный просмотр (директор, устаревший viewer) */

    public static function isDirector(?string $role = null): bool {

        $role ??= $_SESSION['role'] ?? '';

        return in_array($role, ['director', 'viewer'], true);

    }



    /** @deprecated Используйте isDirector() */

    public static function isFullRead(?string $role = null): bool {

        return self::isDirector($role);

    }



    public static function isLawyer(?string $role = null): bool {

        return ($role ?? $_SESSION['role'] ?? '') === 'lawyer';

    }



    public static function isAccountant(?string $role = null): bool {

        return ($role ?? $_SESSION['role'] ?? '') === 'accountant';

    }



    public static function canSeeSection(string $section, ?string $role = null): bool {

        $role ??= $_SESSION['role'] ?? '';

        if ($role === 'admin') {

            return true;

        }

        if (self::isDirector($role)) {

            return true;

        }

        if ($role === 'lawyer') {

            return in_array($section, [

                'header_basic',

                'id_card',

                'enforcement',

                'documents',

            ], true);

        }

        if ($role === 'accountant') {

            return in_array($section, [

                'header_basic',

                'salary',

                'id_card',

                'contracts_orders',

                'documents',

                'regulations',

                'accountable_assets',

                'advances',

            ], true);

        }

        return false;

    }



    public static function canSeeContact(?string $role = null): bool {

        return self::canSeeSection('personal', $role);

    }



    public static function canSeeDocType(string $docType, ?string $role = null): bool {

        $role ??= $_SESSION['role'] ?? '';

        if ($role === 'admin' || self::isDirector($role)) {

            return true;

        }

        if ($role === 'lawyer') {

            return true;

        }

        if ($role === 'accountant') {

            return in_array($docType, [

                'id_card',

                'id_card_back',

                'labor_contract',

                'material_responsibility',

                'nda',

                'dismissal_order',

                'additional_order',

                'salary_bonus_doc',

            ], true);

        }

        return false;

    }



    public static function canExportEducation(?string $role = null): bool {

        $role ??= $_SESSION['role'] ?? '';

        return $role === 'admin' || self::isDirector($role);

    }



    public static function exportColumns(string $type = 'all', ?string $role = null): array {

        $role ??= $_SESSION['role'] ?? '';

        if ($type === 'education') {

            return Export::educationColumns();

        }

        if ($role === 'lawyer') {

            return Export::lawyerColumns();

        }

        if ($role === 'accountant') {

            return Export::accountantColumns();

        }

        return Export::allColumns();

    }

}


