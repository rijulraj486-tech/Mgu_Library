<?php
$file = 'about.php';
$content = file_get_contents($file);

$old = <<< 'OLD'
<section id="library-team" class="page-section">
    <div class="container">
        <div class="section-heading">
            <h2>Meet the Library Team</h2>
            <p>Our dedicated staff is always here to assist and guide you.</p>
        </div>
        <?php if (!empty($grouped_team)): ?>
            <?php foreach ($section_order as $section_name): ?>
                <?php if (isset($grouped_team[$section_name]) && !empty($grouped_team[$section_name])): ?>
                    <div class="section-divider mt-5 mb-4 text-center">
                        <h3 class="section-title-styled" style="font-size: 24px; font-weight: 700; color: #2b62ff; position: relative; display: inline-block; padding-bottom: 10px; margin-bottom: 20px;">
                            <?php echo htmlspecialchars($section_name); ?>
                            <span style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); width: 50px; height: 3px; background: #2b62ff; border-radius: 2px;"></span>
                        </h3>
                    </div>
                    <div class="team-grid mb-5">
                        <?php foreach ($grouped_team[$section_name] as $member): ?>
                            <?php
                            $member_image = !empty($member['image']) ? $member['image'] : 'img/team/user1.jpg';
                            ?>
                            <div class="modern-team-card">
                                <img src="<?php echo htmlspecialchars($member_image); ?>" alt="<?php echo htmlspecialchars($member['name']); ?>">
                                <div class="team-info">
                                    <h4><?php echo htmlspecialchars($member['name']); ?></h4>
                                    <p><?php echo htmlspecialchars($member['title']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            
            <?php 
            // Display any sections not in the predefined order
            foreach ($grouped_team as $section_name => $members): 
                if (!in_array($section_name, $section_order) && !empty($members)):
            ?>
                    <div class="section-divider mt-5 mb-4 text-center">
                        <h3 class="section-title-styled" style="font-size: 24px; font-weight: 700; color: #2b62ff; position: relative; display: inline-block; padding-bottom: 10px; margin-bottom: 20px;">
                            <?php echo htmlspecialchars($section_name); ?>
                            <span style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); width: 50px; height: 3px; background: #2b62ff; border-radius: 2px;"></span>
                        </h3>
                    </div>
                    <div class="team-grid mb-5">
                        <?php foreach ($members as $member): ?>
                            <?php
                            $member_image = !empty($member['image']) ? $member['image'] : 'img/team/user1.jpg';
                            ?>
                            <div class="modern-team-card">
                                <img src="<?php echo htmlspecialchars($member_image); ?>" alt="<?php echo htmlspecialchars($member['name']); ?>">
                                <div class="team-info">
                                    <h4><?php echo htmlspecialchars($member['name']); ?></h4>
                                    <p><?php echo htmlspecialchars($member['title']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
            <?php 
                endif;
            endforeach; 
            ?>
        <?php else: ?>
            <div class="col-12 text-center text-muted">
                <p>Team member information is currently being updated.</p>
            </div>
        <?php endif; ?>
    </div>
</section>
OLD;

$new = <<< 'NEW'
<section id="library-team" class="page-section">
    <div class="container">
        <div class="section-heading">
            <h2>Meet the Library Team</h2>
            <p>Select a section below to view our dedicated staff members.</p>
        </div>
        
        <style>
        .flowchart-wrapper {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 50px;
        }
        .flow-node {
            background: #fff;
            border: 2px solid #2b62ff;
            color: #2b62ff;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            user-select: none;
            text-align: center;
        }
        .flow-node:hover, .flow-node.active {
            background: #2b62ff;
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(43,98,255,0.2);
        }
        .flow-line-vertical {
            width: 2px;
            height: 30px;
            background: #2b62ff;
            margin: 0 auto;
        }
        .flow-grid {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 15px;
            max-width: 900px;
        }
        .team-section-content {
            display: none;
            animation: fadeIn 0.4s ease forwards;
        }
        .team-section-content.active {
            display: block;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        </style>

        <?php if (!empty($grouped_team)): ?>
            <?php
            // Prepare all sections
            $all_sections = [];
            foreach ($section_order as $s) {
                if ($s !== 'Librarian' && isset($grouped_team[$s]) && !empty($grouped_team[$s])) {
                    $all_sections[] = $s;
                }
            }
            foreach ($grouped_team as $s => $m) {
                if ($s !== 'Librarian' && !in_array($s, $section_order) && !empty($m)) {
                    $all_sections[] = $s;
                }
            }
            
            // Set first section to show by default
            $first_active = 'Librarian';
            if (empty($grouped_team['Librarian']) && !empty($all_sections)) {
                $first_active = $all_sections[0];
            }
            ?>
            <div class="flowchart-wrapper">
                <?php if (!empty($grouped_team['Librarian'])): ?>
                <div class="flow-node <?php echo $first_active === 'Librarian' ? 'active' : ''; ?>" data-section="section-librarian">
                    Librarian
                </div>
                <div class="flow-line-vertical"></div>
                <?php endif; ?>
                
                <div class="flow-grid">
                    <?php foreach ($all_sections as $index => $sec): ?>
                        <div class="flow-node <?php echo $first_active === $sec ? 'active' : ''; ?>" data-section="section-<?php echo md5($sec); ?>">
                            <?php echo htmlspecialchars($sec); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="team-content-wrapper">
                <?php if (!empty($grouped_team['Librarian'])): ?>
                <div id="section-librarian" class="team-section-content <?php echo $first_active === 'Librarian' ? 'active' : ''; ?>">
                    <div class="section-divider mb-4 text-center">
                        <h3 class="section-title-styled" style="font-size: 24px; font-weight: 700; color: #2b62ff; position: relative; display: inline-block; padding-bottom: 10px; margin-bottom: 20px;">
                            Librarian
                            <span style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); width: 50px; height: 3px; background: #2b62ff; border-radius: 2px;"></span>
                        </h3>
                    </div>
                    <div class="team-grid mb-5">
                        <?php foreach ($grouped_team['Librarian'] as $member): ?>
                            <?php $member_image = !empty($member['image']) ? $member['image'] : 'img/team/user1.jpg'; ?>
                            <div class="modern-team-card">
                                <img src="<?php echo htmlspecialchars($member_image); ?>" alt="<?php echo htmlspecialchars($member['name']); ?>">
                                <div class="team-info">
                                    <h4><?php echo htmlspecialchars($member['name']); ?></h4>
                                    <p><?php echo htmlspecialchars($member['title']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php foreach ($all_sections as $sec): ?>
                <div id="section-<?php echo md5($sec); ?>" class="team-section-content <?php echo $first_active === $sec ? 'active' : ''; ?>">
                    <div class="section-divider mb-4 text-center">
                        <h3 class="section-title-styled" style="font-size: 24px; font-weight: 700; color: #2b62ff; position: relative; display: inline-block; padding-bottom: 10px; margin-bottom: 20px;">
                            <?php echo htmlspecialchars($sec); ?>
                            <span style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); width: 50px; height: 3px; background: #2b62ff; border-radius: 2px;"></span>
                        </h3>
                    </div>
                    <div class="team-grid mb-5">
                        <?php foreach ($grouped_team[$sec] as $member): ?>
                            <?php $member_image = !empty($member['image']) ? $member['image'] : 'img/team/user1.jpg'; ?>
                            <div class="modern-team-card">
                                <img src="<?php echo htmlspecialchars($member_image); ?>" alt="<?php echo htmlspecialchars($member['name']); ?>">
                                <div class="team-info">
                                    <h4><?php echo htmlspecialchars($member['name']); ?></h4>
                                    <p><?php echo htmlspecialchars($member['title']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const nodes = document.querySelectorAll('.flow-node');
                const sections = document.querySelectorAll('.team-section-content');

                nodes.forEach(node => {
                    node.addEventListener('click', function() {
                        nodes.forEach(n => n.classList.remove('active'));
                        sections.forEach(s => s.classList.remove('active'));

                        this.classList.add('active');

                        const targetId = this.getAttribute('data-section');
                        const targetSection = document.getElementById(targetId);
                        if (targetSection) {
                            targetSection.classList.add('active');
                        }
                    });
                });
            });
            </script>
        <?php else: ?>
            <div class="col-12 text-center text-muted">
                <p>Team member information is currently being updated.</p>
            </div>
        <?php endif; ?>
    </div>
</section>
NEW;

$content = str_replace($old, $new, $content);
file_put_contents($file, $content);
echo "Replaced successfully\n";
?>
