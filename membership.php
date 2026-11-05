<?php
// membership.php
$body_class = 'page-membership';
include 'header.php';
?>

<!-- start banner Area -->
<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">
                    Library Membership
                </h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="membership.php"> Membership</a></p>
            </div>
        </div>
    </div>
</section>

<section class="membership-cta-bar text-center">
    <div class="container">
        <h3 class="mb-3" style="font-weight: 600; color: #333;">Join the MGU Library Community Today</h3>
        <p class="lead mb-4" style="color: #555;">Access thousands of resources, digital archives, and research materials.</p>
        <a href="membership_form.php" class="btn btn-theme-yellow btn-lg px-5 py-3" style="font-weight: 600; border-radius: 50px; font-size: 1.1rem;">
            <i class="fa fa-id-card mr-2"></i> Apply Online for Membership
        </a>
        <a href="membership_status.php" class="btn btn-outline-dark btn-lg px-5 py-3 ml-2 mt-3 mt-md-0" style="font-weight: 600; border-radius: 50px; font-size: 1.1rem;">
            <i class="fa fa-search mr-2"></i> Check Membership Status
        </a>
    </div>
</section>

<?php
$membership_cards = [
    [
        'name' => 'Temporary Membership',
        'icon' => 'fa-clock-o',
        'accent' => 'sunset',
        'summary' => 'Short-term access for visitors and researchers who need to use library resources.',
        'eligibility' => 'Non-members, guest lecturers, principal investigators, and researchers awaiting registration orders may apply.',
        'fee' => '₹50 temporary membership fee.',
        'access' => 'Valid for seven consecutive working days. Approved research-related cases may receive up to three months.',
        'requirements' => 'Prescribed application and the documents requested by the library. Book lending is not included.',
        'application_url' => 'membership_form.php?type=Temporary',
    ],
    [
        'name' => 'Student Membership',
        'icon' => 'fa-graduation-cap',
        'accent' => 'ocean',
        'summary' => 'Library membership for students enrolled at Mahatma Gandhi University and eligible affiliated institutions.',
        'eligibility' => 'Students of the university and postgraduate students of aided affiliated colleges, subject to institutional approval.',
        'fee' => '₹200 one-time caution deposit for university students.',
        'access' => 'Regular library services and borrowing privileges according to library rules and the approved membership conditions.',
        'requirements' => 'Approved application, student and institution details, photograph, and the applicable caution deposit.',
        'application_url' => 'membership_form.php?type=Student%20Membership',
    ],
    [
        'name' => 'Faculty Membership',
        'icon' => 'fa-university',
        'accent' => 'leaf',
        'summary' => 'Full library access for teaching staff and eligible faculty members.',
        'eligibility' => 'Teachers of Mahatma Gandhi University and teachers of eligible aided affiliated colleges.',
        'fee' => '₹500 one-time caution deposit for teachers.',
        'access' => 'Regular library services and borrowing privileges according to library rules.',
        'requirements' => 'Approved application, faculty status, photograph, and supporting institution details. Contract staff must provide an appointment order.',
        'application_url' => 'membership_form.php?type=Faculty%20Membership',
    ],
    [
        'name' => 'Research Scholar Membership',
        'icon' => 'fa-flask',
        'accent' => 'plum',
        'summary' => 'Research-focused membership with access to the library resources needed for scholarly work.',
        'eligibility' => 'Research scholars of the university and eligible affiliated colleges with valid registration.',
        'fee' => '₹200 one-time caution deposit for university research scholars.',
        'access' => 'Regular library services and borrowing privileges according to library rules.',
        'requirements' => 'Research registration order, recommendation from the research guide and head of research centre, photograph, and required documents. Provisional registration is not accepted.',
        'application_url' => 'membership_form.php?type=Research%20Scholar%20Membership',
    ],
    [
        'name' => 'Non-Teaching Staff Membership',
        'icon' => 'fa-briefcase',
        'accent' => 'copper',
        'summary' => 'Library membership for eligible non-teaching employees of the university.',
        'eligibility' => 'Non-teaching staff of Mahatma Gandhi University.',
        'fee' => '₹200 one-time caution deposit.',
        'access' => 'Regular library services and borrowing privileges according to library rules.',
        'requirements' => 'Application recommended by the concerned Assistant Registrar or higher authority, photograph, and required employment details.',
        'application_url' => 'membership_form.php?type=Non-Teaching%20Staff%20Membership',
    ],
    [
        'name' => 'Graduate Membership',
        'icon' => 'fa-certificate',
        'accent' => 'gold',
        'summary' => 'A yearly membership route for graduates who want continued access to library resources.',
        'eligibility' => 'Graduates in any discipline from a recognised university.',
        'fee' => '₹1,000 caution deposit plus ₹250 annual renewal subscription.',
        'access' => 'Valid for one year and renewable annually according to library rules.',
        'requirements' => 'Original degree certificate for verification. The application, photograph, and certificate copy must be attested by a gazetted officer with at least three years of service remaining.',
        'application_url' => 'membership_form.php?type=Graduate%20Membership',
    ],
    [
        'name' => 'DASP Membership',
        'icon' => 'fa-book',
        'accent' => 'indigo',
        'summary' => 'Membership for DASP participants who need library support during their course period.',
        'eligibility' => 'Students enrolled in DASP programmes at the university.',
        'fee' => 'Membership Fee: ₹500 for reference-only membership and ₹1,000 for membership with book-lending privileges',
        'access' => 'Library services and borrowing privileges according to the approved DASP membership conditions and course duration.',
        'requirements' => 'Course and duration details, DASP recommendation letter, photograph, payment receipt, and the other documents listed in the application form.',
        'application_url' => 'membership_form.php?type=DASP%20Membership',
    ],
    [
        'name' => 'Institutional Membership',
        'icon' => 'fa-building',
        'accent' => 'ocean',
        'summary' => 'Annual library membership for eligible affiliated colleges and institutions.',
        'eligibility' => 'Affiliated colleges and other institutions approved by the library may apply through their authorised representative.',
        'fee' => '₹5,000 caution deposit plus ₹2,000 annual subscription.',
        'access' => 'Up to ten books may be issued, subject to library rules and annual renewal.',
        'requirements' => 'Approved institutional application, authorised representative details, photograph, payment receipt, and documents requested by the library.',
        'application_url' => 'membership_form.php?type=Institutional%20Membership',
    ],
];
?>

<style>
.membership-modern-section { padding: 58px 0 76px; background: radial-gradient(circle at 8% 8%, rgba(248, 182, 0, .1), transparent 27%), linear-gradient(180deg, #fffdf8 0%, #f4f7fb 100%); }
.membership-intro { max-width: 760px; margin: 0 auto 32px; text-align: center; }
.membership-intro h2 { margin: 0 0 10px; color: #102743; font-size: 34px; font-weight: 800; }
.membership-intro p { margin: 0; color: #64748b; font-size: 16px; line-height: 1.7; }
.membership-card-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; }
.membership-choice-card { -webkit-appearance: none; appearance: none; position: relative; display: flex; min-height: 288px; flex-direction: column; padding: 24px; border: 1px solid transparent; border-top-width: 5px; border-radius: 16px; color: #172235; text-align: left; transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease; }
.membership-choice-card:hover, .membership-choice-card:focus-visible { border-color: #172235; box-shadow: 0 20px 38px rgba(15, 23, 42, .2); outline: none; transform: translateY(-6px); }
.membership-card-icon { display: inline-flex; width: 58px; height: 58px; align-items: center; justify-content: center; margin-bottom: 22px; border: 0; border-radius: 50%; color: #fff !important; font-size: 23px; box-shadow: 0 8px 18px rgba(15, 23, 42, .16); }
.membership-choice-card.sunset .membership-card-icon { background: #e58a00 !important; }
.membership-choice-card.sunset { border-color: #e5a52d; background: linear-gradient(145deg, #fff8e5, #ffe3a5) !important; box-shadow: 0 12px 28px rgba(229, 138, 0, .16); }
.membership-choice-card.ocean .membership-card-icon { background: #183b62 !important; }
.membership-choice-card.ocean { border-color: #7895b5; background: linear-gradient(145deg, #f3f7fb, #d6e2f0) !important; box-shadow: 0 12px 28px rgba(16, 39, 67, .14); }
.membership-choice-card.leaf .membership-card-icon { background: #5d7f48 !important; }
.membership-choice-card.leaf { border-color: #9bb786; background: linear-gradient(145deg, #f5f8ef, #dce9d1) !important; box-shadow: 0 12px 28px rgba(93, 127, 72, .14); }
.membership-choice-card.plum .membership-card-icon { background: #b52016 !important; }
.membership-choice-card.plum { border-color: #d1785d; background: linear-gradient(145deg, #fff5ef, #f3d0c1) !important; box-shadow: 0 12px 28px rgba(181, 32, 22, .14); }
.membership-choice-card.copper .membership-card-icon { background: #a05a00 !important; }
.membership-choice-card.copper { border-color: #d29a54; background: linear-gradient(145deg, #fff8ed, #f1d5ac) !important; box-shadow: 0 12px 28px rgba(160, 90, 0, .14); }
.membership-choice-card.gold .membership-card-icon { background: #b06a00 !important; }
.membership-choice-card.gold { border-color: #d9b24a; background: linear-gradient(145deg, #fffbea, #f3df93) !important; box-shadow: 0 12px 28px rgba(176, 106, 0, .16); }
.membership-choice-card.indigo .membership-card-icon { background: #294b77 !important; }
.membership-choice-card.indigo { border-color: #8ba2c0; background: linear-gradient(145deg, #f4f7fc, #d5e0ef) !important; box-shadow: 0 12px 28px rgba(41, 75, 119, .14); }
.membership-choice-card h3 { margin: 0 0 10px; color: #172235; font-size: 19px; font-weight: 800; line-height: 1.25; }
.membership-choice-card p { flex: 1; margin: 0; color: #64748b; font-size: 14px; line-height: 1.65; }
.membership-card-action { display: inline-flex; width: fit-content; align-items: center; gap: 8px; margin-top: 20px; padding: 9px 13px; border: 0 !important; border-radius: 999px; background: rgba(255, 255, 255, .72) !important; box-shadow: none !important; color: #172235; cursor: pointer; font: inherit; font-size: 13px; font-weight: 800; outline: 0 !important; }
.membership-card-action i { font-size: 12px; transition: transform .2s ease; }
.membership-choice-card:hover .membership-card-action i, .membership-choice-card:focus-visible .membership-card-action i { transform: translateX(4px); }
.membership-apply-note { display: flex; align-items: center; justify-content: space-between; gap: 18px; margin-top: 28px; padding: 22px 26px; border-radius: 14px; background: linear-gradient(135deg, #102743, #1d2433); color: #fff; box-shadow: 0 16px 30px rgba(16, 39, 67, .18); }
.membership-apply-note p { margin: 0; color: #dce5f0; line-height: 1.55; }
.membership-apply-note a { flex: 0 0 auto; color: #172235; font-weight: 800; }
.membership-modal { position: fixed; z-index: 100000; inset: 0; display: none; align-items: center; justify-content: center; padding: 24px; background: rgba(15, 23, 42, .68); }
.membership-modal.is-open { display: flex; }
.membership-modal-dialog { position: relative; width: min(720px, 100%); max-height: min(720px, calc(100vh - 48px)); overflow-y: auto; border-radius: 18px; background: #fff; box-shadow: 0 28px 70px rgba(15, 23, 42, .3); }
.membership-modal-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; padding: 28px 30px 22px; border-bottom: 1px solid #e7ebf0; background: linear-gradient(135deg, #fffdf7, #f6f8fb); }
.membership-modal-header h2 { margin: 0; color: #172235; font-size: 26px; font-weight: 800; }
.membership-modal-header p { margin: 7px 0 0; color: #64748b; font-size: 14px; }
.membership-modal-close { display: inline-grid; width: 38px; height: 38px; flex: 0 0 auto; place-items: center; border: 0; border-radius: 50%; background: #eef2f6; color: #172235; cursor: pointer; font-size: 22px; }
.membership-modal-close:hover, .membership-modal-close:focus { background: #f8b600; outline: none; }
.membership-modal-body { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; padding: 26px 30px 30px; }
.membership-modal-item { padding: 18px; border: 1px solid #e6ebf1; border-radius: 12px; background: #fbfcfe; }
.membership-modal-item h3 { margin: 0 0 8px; color: #a56a00; font-size: 14px; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; }
.membership-modal-item p { margin: 0; color: #475569; font-size: 14px; line-height: 1.7; }
.membership-modal-item.full-width { grid-column: 1 / -1; }
.membership-modal-apply { display: flex; align-items: center; justify-content: space-between; gap: 18px; grid-column: 1 / -1; padding: 20px; border-radius: 12px; background: linear-gradient(135deg, #102743, #1d4c79); color: #fff; }
.membership-modal-apply p { margin: 0; color: #e3edf8; font-size: 14px; line-height: 1.55; }
.membership-modal-apply .btn { flex: 0 0 auto; font-weight: 800; }
body.membership-modal-open { overflow: hidden; }
@media (max-width: 1100px) { .membership-card-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 767px) { .membership-modern-section { padding: 42px 0 58px; } .membership-intro h2 { font-size: 28px; } .membership-card-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .membership-apply-note, .membership-modal-apply { align-items: flex-start; flex-direction: column; } .membership-modal { padding: 14px; } .membership-modal-header { padding: 22px 20px 18px; } .membership-modal-header h2 { font-size: 22px; } .membership-modal-body { grid-template-columns: 1fr; padding: 20px; } .membership-modal-item.full-width, .membership-modal-apply { grid-column: auto; } }
@media (max-width: 480px) { .membership-card-grid { grid-template-columns: 1fr; } .membership-choice-card { min-height: 0; } }

body.public-site-page:not(.page-home) .membership-choice-card.sunset { background: linear-gradient(145deg, #fff8e5, #ffe3a5) !important; border: 1px solid #e5a52d !important; border-top-width: 5px !important; box-shadow: 0 12px 28px rgba(229, 138, 0, .16) !important; }
body.public-site-page:not(.page-home) .membership-choice-card.ocean { background: linear-gradient(145deg, #f3f7fb, #d6e2f0) !important; border: 1px solid #7895b5 !important; border-top-width: 5px !important; box-shadow: 0 12px 28px rgba(16, 39, 67, .14) !important; }
body.public-site-page:not(.page-home) .membership-choice-card.leaf { background: linear-gradient(145deg, #f5f8ef, #dce9d1) !important; border: 1px solid #9bb786 !important; border-top-width: 5px !important; box-shadow: 0 12px 28px rgba(93, 127, 72, .14) !important; }
body.public-site-page:not(.page-home) .membership-choice-card.plum { background: linear-gradient(145deg, #fff5ef, #f3d0c1) !important; border: 1px solid #d1785d !important; border-top-width: 5px !important; box-shadow: 0 12px 28px rgba(181, 32, 22, .14) !important; }
body.public-site-page:not(.page-home) .membership-choice-card.copper { background: linear-gradient(145deg, #fff8ed, #f1d5ac) !important; border: 1px solid #d29a54 !important; border-top-width: 5px !important; box-shadow: 0 12px 28px rgba(160, 90, 0, .14) !important; }
body.public-site-page:not(.page-home) .membership-choice-card.gold { background: linear-gradient(145deg, #fffbea, #f3df93) !important; border: 1px solid #d9b24a !important; border-top-width: 5px !important; box-shadow: 0 12px 28px rgba(176, 106, 0, .16) !important; }
body.public-site-page:not(.page-home) .membership-choice-card.indigo { background: linear-gradient(145deg, #f4f7fc, #d5e0ef) !important; border: 1px solid #8ba2c0 !important; border-top-width: 5px !important; box-shadow: 0 12px 28px rgba(41, 75, 119, .14) !important; }
body.public-site-page:not(.page-home) .membership-choice-card h3 { color: #172235 !important; }
body.public-site-page:not(.page-home) .membership-choice-card p { color: #334155 !important; }
body.public-site-page:not(.page-home) .membership-card-action { width: fit-content; border: 0 !important; border-radius: 999px !important; background: rgba(255, 255, 255, .72) !important; color: #172235 !important; box-shadow: none !important; }
body.public-site-page:not(.page-home) .membership-choice-card.sunset .membership-card-icon { background: #e58a00 !important; color: #fff !important; }
body.public-site-page:not(.page-home) .membership-choice-card.ocean .membership-card-icon { background: #183b62 !important; color: #fff !important; }
body.public-site-page:not(.page-home) .membership-choice-card.leaf .membership-card-icon { background: #5d7f48 !important; color: #fff !important; }
body.public-site-page:not(.page-home) .membership-choice-card.plum .membership-card-icon { background: #b52016 !important; color: #fff !important; }
body.public-site-page:not(.page-home) .membership-choice-card.copper .membership-card-icon { background: #a05a00 !important; color: #fff !important; }
body.public-site-page:not(.page-home) .membership-choice-card.gold .membership-card-icon { background: #b06a00 !important; color: #fff !important; }
body.public-site-page:not(.page-home) .membership-choice-card.indigo .membership-card-icon { background: #294b77 !important; color: #fff !important; }
</style>

<section class="membership-modern-section">
    <div class="container">
        <div class="membership-intro">
            <h2>Choose Your Library Membership</h2>
            <p>Explore the membership available at MGU Library. Select a card to view eligibility, fees, access, and the documents required to apply.</p>
        </div>

        <div class="membership-card-grid">
            <?php foreach ($membership_cards as $index => $membership) : ?>
                <?php $modal_id = 'membership-modal-' . $index; ?>
                <button class="membership-choice-card <?php echo htmlspecialchars($membership['accent']); ?>" type="button" data-membership-modal="<?php echo htmlspecialchars($modal_id); ?>" aria-controls="<?php echo htmlspecialchars($modal_id); ?>">
                    <span class="membership-card-icon"><i class="fa <?php echo htmlspecialchars($membership['icon']); ?>" aria-hidden="true"></i></span>
                    <h3><?php echo htmlspecialchars($membership['name']); ?></h3>
                    <p><?php echo htmlspecialchars($membership['summary']); ?></p>
                    <span class="membership-card-action">View full details <i class="fa fa-arrow-right" aria-hidden="true"></i></span>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="membership-apply-note">
            <p>Ready to apply? Complete the online form and upload the documents required for your membership category.</p>
            <a href="membership_form.php" class="btn btn-theme-yellow">Apply Online <i class="fa fa-arrow-right ml-1" aria-hidden="true"></i></a>
        </div>
    </div>
</section>

<?php foreach ($membership_cards as $index => $membership) : ?>
    <?php $modal_id = 'membership-modal-' . $index; ?>
    <div class="membership-modal" id="<?php echo htmlspecialchars($modal_id); ?>" role="dialog" aria-modal="true" aria-labelledby="<?php echo htmlspecialchars($modal_id . '-title'); ?>" aria-hidden="true">
        <div class="membership-modal-dialog" role="document">
            <div class="membership-modal-header">
                <div>
                    <h2 id="<?php echo htmlspecialchars($modal_id . '-title'); ?>"><?php echo htmlspecialchars($membership['name']); ?></h2>
                    <p><?php echo htmlspecialchars($membership['summary']); ?></p>
                </div>
                <button class="membership-modal-close" type="button" aria-label="Close membership details"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="membership-modal-body">
                <div class="membership-modal-item"><h3>Who can apply</h3><p><?php echo htmlspecialchars($membership['eligibility']); ?></p></div>
                <div class="membership-modal-item"><h3>Fee or deposit</h3><p><?php echo htmlspecialchars($membership['fee']); ?></p></div>
                <div class="membership-modal-item"><h3>Access and validity</h3><p><?php echo htmlspecialchars($membership['access']); ?></p></div>
                <div class="membership-modal-item"><h3>Documents and conditions</h3><p><?php echo htmlspecialchars($membership['requirements']); ?></p></div>
                <div class="membership-modal-apply">
                    <p>Ready to apply for <?php echo htmlspecialchars($membership['name']); ?>? The matching application form is already selected for you.</p>
                    <a href="<?php echo htmlspecialchars($membership['application_url']); ?>" class="btn btn-theme-yellow">Apply for this membership <i class="fa fa-arrow-right ml-1" aria-hidden="true"></i></a>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var membershipButtons = document.querySelectorAll('[data-membership-modal]');
    var openModal = null;
    var lastFocusedElement = null;

    function closeMembershipModal() {
        if (!openModal) return;
        openModal.classList.remove('is-open');
        openModal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('membership-modal-open');
        if (lastFocusedElement) lastFocusedElement.focus();
        openModal = null;
    }

    membershipButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var modal = document.getElementById(button.getAttribute('data-membership-modal'));
            if (!modal) return;
            lastFocusedElement = button;
            openModal = modal;
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('membership-modal-open');
            modal.querySelector('.membership-modal-close').focus();
        });
    });

    document.querySelectorAll('.membership-modal').forEach(function (modal) {
        modal.querySelector('.membership-modal-close').addEventListener('click', closeMembershipModal);
        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeMembershipModal();
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeMembershipModal();
    });
});
</script>
<?php include 'footer.php'; ?>

