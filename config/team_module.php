<?php

if (!function_exists('team_module_sections')) {
    function team_module_sections()
    {
        return [
            'University Librarian',
            'Acquisition Section I',
            'Acquisition Section II',
            'Technical Section',
            'Circulation Section',
            'Maintenance Section',
            'Periodical Section',
            'Reference Section',
            'Documentation Section',
            'Electronic Thesis and Dissertations',
            'Study Centre Collection',
            'Administrative Staff',
            'Other',
        ];
    }
}

if (!function_exists('team_module_default_image')) {
    function team_module_default_image()
    {
        return 'img/team/6a27e090db861_IMG_9300.jpg';
    }
}

if (!function_exists('team_module_staff_image')) {
    function team_module_staff_image($name)
    {
        $image_directory = dirname(__DIR__) . '/img/team';
        $images = glob($image_directory . '/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
        $normalise = static function ($value) {
            return preg_replace('/[^a-z0-9]/', '', strtolower((string) $value));
        };
        $member_key = $normalise(preg_replace('/^dr\.?\s+/i', '', $name));

        foreach ($images as $image_path) {
            $image_name = pathinfo($image_path, PATHINFO_FILENAME);
            if ($normalise($image_name) === $member_key) {
                return 'img/team/' . basename($image_path);
            }
        }

        $aliases = [
            'anchanaar' => 'ANCHAN A R.jpeg',
            'meerar' => 'MEERA.jpeg',
            'nikhithanixon' => 'NIKITHA NIXSON.jpeg',
        ];
        if (isset($aliases[$member_key]) && is_file($image_directory . '/' . $aliases[$member_key])) {
            return 'img/team/' . $aliases[$member_key];
        }

        return null;
    }
}

if (!function_exists('team_module_ensure_schema')) {
    function team_module_ensure_schema(PDO $pdo)
    {
        $columns = [];
        foreach ($pdo->query('SHOW COLUMNS FROM team') as $column) {
            $columns[$column['Field']] = true;
        }

        if (!isset($columns['section'])) {
            $pdo->exec("ALTER TABLE team ADD COLUMN section VARCHAR(255) NOT NULL DEFAULT 'Other' AFTER display_order");
        }

        if (!isset($columns['email'])) {
            $pdo->exec("ALTER TABLE team ADD COLUMN email VARCHAR(255) NULL AFTER section");
        }
    }
}

if (!function_exists('team_module_seed_members')) {
    function team_module_seed_members()
    {
        return [
            ['name' => 'Letha Aravind', 'title' => 'Deputy Librarian i/c of University Librarian', 'section' => 'University Librarian', 'email' => 'library@mgu.ac.in', 'display_order' => 1],
            ['name' => 'Susan Chacko', 'title' => 'Assistant Librarian Gr.I', 'section' => 'Acquisition Section I', 'email' => 'mguacqn@gmail.com', 'display_order' => 2],
            ['name' => 'Aparna Ramkumar', 'title' => 'Professional Assistant Gr.I', 'section' => 'Acquisition Section I', 'email' => null, 'display_order' => 3],
            ['name' => 'Dr. Deepa R', 'title' => 'Assistant Librarian (UGC)', 'section' => 'Acquisition Section II', 'email' => 'mgulacq2@gmail.com', 'display_order' => 4],
            ['name' => 'Ashitha K', 'title' => 'Professional Assistant Gr. I', 'section' => 'Acquisition Section II', 'email' => null, 'display_order' => 5],
            ['name' => 'Dr. Savithry T K', 'title' => 'Assistant Librarian (UGC)', 'section' => 'Technical Section', 'email' => 'technicalmgul@gmail.com', 'display_order' => 6],
            ['name' => 'Geetha M P', 'title' => 'Reference Assistant', 'section' => 'Technical Section', 'email' => null, 'display_order' => 7],
            ['name' => 'Dr. Gireesh Kumar V', 'title' => 'Assistant Librarian Gr.II', 'section' => 'Circulation Section', 'email' => 'mgcirculation@gmail.com', 'display_order' => 8],
            ['name' => 'Sreeja P S', 'title' => 'Reference Assistant', 'section' => 'Circulation Section', 'email' => null, 'display_order' => 9],
            ['name' => 'Salini P N', 'title' => 'Professional Assistant Gr.II', 'section' => 'Circulation Section', 'email' => null, 'display_order' => 10],
            ['name' => 'Pushpalatha R Sathyan', 'title' => 'Professional Assistant Gr.II', 'section' => 'Circulation Section', 'email' => null, 'display_order' => 11],
            ['name' => 'Asha K J', 'title' => 'Professional Assistant Gr.II', 'section' => 'Circulation Section', 'email' => null, 'display_order' => 12],
            ['name' => 'Anila K Sukumaran', 'title' => 'Professional Assistant Gr.II', 'section' => 'Circulation Section', 'email' => null, 'display_order' => 13],
            ['name' => 'Dr. Sabu K', 'title' => 'Assistant Librarian Gr.I', 'section' => 'Maintenance Section', 'email' => 'mainmgul@gmail.com', 'display_order' => 14],
            ['name' => 'Anchana A R', 'title' => 'Reference Assistant', 'section' => 'Maintenance Section', 'email' => null, 'display_order' => 15],
            ['name' => 'Dr. Ancy Jacob', 'title' => 'Reference Assistant', 'section' => 'Maintenance Section', 'email' => null, 'display_order' => 16],
            ['name' => 'Bincy Pakkulathil', 'title' => 'Professional Assistant Gr.I', 'section' => 'Maintenance Section', 'email' => null, 'display_order' => 17],
            ['name' => 'Sruthi N', 'title' => 'Professional Assistant Gr.I', 'section' => 'Maintenance Section', 'email' => null, 'display_order' => 18],
            ['name' => 'Dr. Deepa P K', 'title' => 'Professional Assistant Gr.II', 'section' => 'Maintenance Section', 'email' => null, 'display_order' => 19],
            ['name' => 'Saritha R', 'title' => 'Assistant Librarian Gr.I', 'section' => 'Periodical Section', 'email' => 'mgulperd@gmail.com', 'display_order' => 20],
            ['name' => 'Nikhitha Nixon', 'title' => 'Professional Assistant Gr. I', 'section' => 'Periodical Section', 'email' => null, 'display_order' => 21],
            ['name' => 'Dr. Shaini Gopinath A', 'title' => 'Assistant Librarian Gr.I', 'section' => 'Reference Section', 'email' => 'mgulreference3@gmail.com', 'display_order' => 22],
            ['name' => 'Dr. Sumana K P', 'title' => 'Professional Assistant Gr.I', 'section' => 'Reference Section', 'email' => null, 'display_order' => 23],
            ['name' => 'Siju Jose M', 'title' => 'Assistant Librarian Gr.II', 'section' => 'Documentation Section', 'email' => 'mgulds19@gmail.com', 'display_order' => 24],
            ['name' => 'Soumya K S', 'title' => 'Reference Assistant', 'section' => 'Documentation Section', 'email' => null, 'display_order' => 25],
            ['name' => 'Meera R', 'title' => 'Professional Assistant Gr.II', 'section' => 'Documentation Section', 'email' => null, 'display_order' => 26],
            ['name' => 'Dr. Vimal Kumar V', 'title' => 'Assistant Librarian Gr.II', 'section' => 'Electronic Thesis and Dissertations', 'email' => 'mguetdlab@gmail.com', 'display_order' => 27],
            ['name' => 'Dr. Indira B', 'title' => 'Assistant Librarian Gr.II', 'section' => 'Electronic Thesis and Dissertations', 'email' => null, 'display_order' => 28],
            ['name' => 'Viju V', 'title' => 'Assistant Librarian Gr.II', 'section' => 'Study Centre Collection', 'email' => 'studycentrecollection@gmail.com', 'display_order' => 29],
            ['name' => 'Aswathy Ajayan', 'title' => 'Professional Assistant Gr.I', 'section' => 'Study Centre Collection', 'email' => null, 'display_order' => 30],
            ['name' => 'Sanish Sathyan', 'title' => 'Professional Assistant Gr.II', 'section' => 'Study Centre Collection', 'email' => null, 'display_order' => 31],
            ['name' => 'Neenamol M G', 'title' => 'Professional Assistant Gr.II', 'section' => 'Study Centre Collection', 'email' => null, 'display_order' => 32],
            ['name' => 'Mary Antony', 'title' => 'Professional Assistant Gr.II', 'section' => 'Study Centre Collection', 'email' => null, 'display_order' => 33],
            ['name' => 'Joy Mathew', 'title' => 'Administrative Officer', 'section' => 'Administrative Staff', 'email' => 'mguloffice@mgu.ac.in', 'display_order' => 34],
            ['name' => 'Vishnu R', 'title' => 'Assistant Section Officer', 'section' => 'Administrative Staff', 'email' => null, 'display_order' => 35],
        ];
    }
}

if (!function_exists('team_module_seed_if_empty')) {
    function team_module_seed_if_empty(PDO $pdo)
    {
        $count = (int) $pdo->query('SELECT COUNT(*) FROM team')->fetchColumn();
        if ($count > 0) {
            return;
        }

        $default_image = team_module_default_image();
        $stmt = $pdo->prepare('INSERT INTO team (name, title, section, email, image, display_order) VALUES (?, ?, ?, ?, ?, ?)');

        foreach (team_module_seed_members() as $member) {
            $stmt->execute([
                $member['name'],
                $member['title'],
                $member['section'],
                $member['email'],
                $default_image,
                $member['display_order'],
            ]);
        }
    }
}
