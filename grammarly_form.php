<?php
$body_class = 'page-grammarly page-grammarly-form';
require_once 'header.php';
require_once __DIR__ . '/config/grammarly_applications.php';
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/upload_helper.php';

ensure_grammarly_applications_table($pdo);

$success = false;
$message = $_SESSION['grammarly_form_flash'] ?? '';
unset($_SESSION['grammarly_form_flash']);
$errors = [];
$form = [
    'name' => '',
    'email' => '',
    'department' => '',
    'other_department' => '',
    'institution' => '',
    'programme' => '',
    'other_programme' => '',
    'address' => '',
    'phone' => '',
    'phone_local' => '',
    'phone_country_code' => '',
    'phone_country_iso' => '',
    'membership' => '',
    'phone_verified' => '0',
    'verified_phone' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    mgu_require_form_csrf();
    foreach ($form as $key => $value) {
        $form[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if ($form['name'] === '') {
        $errors['name'] = 'Required';
    }
    if ($form['email'] === '') {
        $errors['email'] = 'Email required';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address';
    }
    if ($form['department'] === '') {
        $errors['department'] = 'Required';
    } elseif ($form['department'] === 'Others' && $form['other_department'] === '') {
        $errors['other_department'] = 'Specify department';
    }
    if ($form['institution'] === '') {
        $errors['institution'] = 'Required';
    }
    if ($form['programme'] === '') {
        $errors['programme'] = 'Required';
    } elseif ($form['programme'] === 'Others' && $form['other_programme'] === '') {
        $errors['other_programme'] = 'Specify programme';
    }
    if ($form['address'] === '') {
        $errors['address'] = 'Address required';
    }
    if ($form['phone_local'] === '') {
        $errors['phone'] = 'Mobile required';
    } elseif ($form['phone'] === '' || !preg_match('/^\+[1-9][0-9]{5,17}$/', $form['phone'])) {
        $errors['phone'] = 'Enter a valid mobile number with country code';
    } elseif (($form['phone_verified'] ?? '0') !== '1' || ($form['verified_phone'] ?? '') !== $form['phone']) {
        $errors['phone'] = 'Please verify the mobile number';
    }
    if ($form['membership'] === '') {
        $errors['membership'] = 'Required';
    }
    if (empty($_FILES['signature']['name']) || (int) ($_FILES['signature']['error'] ?? 0) !== 0) {
        $errors['signature'] = 'Upload signature';
    }
    if (empty($_FILES['recommend']['name']) || (int) ($_FILES['recommend']['error'] ?? 0) !== 0) {
        $errors['recommend'] = 'Upload recommendation';
    }

    $image_types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $document_types = $image_types + ['application/pdf' => 'pdf'];
    if (empty($errors['signature']) && !mgu_uploaded_file_is_allowed($_FILES['signature'], $image_types)) {
        $errors['signature'] = 'Use a JPG, PNG, or WEBP file up to 5 MB.';
    }
    if (empty($errors['recommend']) && !mgu_uploaded_file_is_allowed($_FILES['recommend'], $document_types)) {
        $errors['recommend'] = 'Use a PDF, JPG, PNG, or WEBP file up to 5 MB.';
    }

    $department_value = $form['department'] === 'Others' ? $form['other_department'] : $form['department'];
    $programme_value = $form['programme'] === 'Others' ? $form['other_programme'] : $form['programme'];

    if (empty($errors)) {
        $upload_dir = __DIR__ . '/uploads/private/grammarly/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0750, true);
        }

        $signature_name = mgu_upload_file($_FILES['signature'], $upload_dir, $image_types);
        $recommend_name = mgu_upload_file($_FILES['recommend'], $upload_dir, $document_types);
        if ($signature_name !== false && $signature_name !== '') {
            $signature_name = 'private/grammarly/' . $signature_name;
        }
        if ($recommend_name !== false && $recommend_name !== '') {
            $recommend_name = 'private/grammarly/' . $recommend_name;
        }
        if ($signature_name === false) {
            $errors['signature'] = 'Signature upload failed';
        }
        if ($recommend_name === false) {
            $errors['recommend'] = 'Recommendation upload failed';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'INSERT INTO grammarly_applications
                (name, email, department, institution, programme, address, mobile, membership, signature, recommendation)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $form['name'],
                $form['email'],
                $department_value,
                $form['institution'],
                $programme_value,
                $form['address'],
                $form['phone'],
                $form['membership'],
                $signature_name,
                $recommend_name,
            ]);

            $success = true;
            $_SESSION['grammarly_form_flash'] = "<div class='success-msg'>Grammarly application submitted successfully.</div>";
            header('Location: grammarly_form.php?submitted=1');
            exit;
        }
    }

    if (!$success && $message === '') {
        $message = "<div class='error-msg'>Please correct the highlighted fields and try again.</div>";
    }
}
?>

<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">Grammarly Premium Form</h1>
                <p class="text-white link-nav"><a href="index.php">Home</a> <span class="lnr lnr-arrow-right"></span> <a href="grammarly_premium.php">Grammarly Premium</a> <span class="lnr lnr-arrow-right"></span> <a href="grammarly_form.php">Application Form</a></p>
            </div>
        </div>
    </div>
</section>

<style>
.form-card {
    max-width: 950px;
    margin: 40px auto;
    background: #fff;
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.full {
    grid-column: 1 / -1;
}

.field {
    display: flex;
    flex-direction: column;
}

.grammarly-form-card label {
    font-weight: 600;
    margin-bottom: 6px;
    color: #163d7a;
}

.grammarly-form-card input,
.grammarly-form-card select,
.grammarly-form-card textarea {
    width: 100%;
    padding: 12px;
    border-radius: 8px;
    border: 1px solid #ccc;
    transition: 0.3s;
}

.grammarly-form-card input:focus,
.grammarly-form-card select:focus,
.grammarly-form-card textarea:focus {
    border-color: #1a73e8;
    box-shadow: 0 0 5px rgba(26, 115, 232, 0.3);
    outline: none;
}

.error {
    color: #d93025;
    font-size: 12px;
    margin-top: 4px;
    min-height: 16px;
}

.file-box {
    border: 2px dashed #ccc;
    padding: 10px;
    border-radius: 8px;
    background: #fafafa;
}

.submit-button {
    background: linear-gradient(45deg, #1a73e8, #0d47a1);
    color: #fff;
    padding: 12px 40px;
    border: none;
    border-radius: 30px;
    cursor: pointer;
    font-size: 16px;
    transition: 0.3s;
}

.submit-button:hover {
    transform: scale(1.03);
}

.phone-field-shell {
    display: flex;
    align-items: stretch;
    width: 100%;
    border: 1px solid #ccc;
    border-radius: 8px;
    overflow: hidden;
    background: #fff;
}

.phone-field-shell select,
.phone-field-shell input {
    height: 48px;
}

.phone-field-shell select {
    width: 130px;
    min-width: 130px;
    border: 0;
    border-right: 1px solid #ccc;
    border-radius: 0;
    background: #f4f4f4;
    font-weight: 600;
    padding: 0 10px;
    outline: none;
    box-shadow: none;
}

.phone-field-shell input {
    flex: 1;
    border: 0 !important;
    border-radius: 0;
    box-shadow: none !important;
}

.phone-field-shell:focus-within {
    border-color: #1a73e8;
    box-shadow: 0 0 5px rgba(26, 115, 232, 0.3);
}

@media (max-width: 575px) {
    .phone-field-shell {
        flex-direction: column;
    }

    .phone-field-shell select {
        width: 100%;
        min-width: 100%;
        border-right: 1px solid #ccc;
        border-bottom: 1px solid #ccc;
    }

    .phone-field-shell input {
        border-radius: 0;
    }
}

.note {
    background: #fff3cd;
    padding: 15px;
    border-radius: 10px;
    margin-top: 20px;
}

.checkbox-container {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 10px;
}

.checkbox-container input {
    width: 14px;
    height: 14px;
}

@media (max-width: 768px) {
    .form-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<section style="padding: 40px 15px 60px;">
    <div class="form-card grammarly-form-card">
        <div style="text-align:center; margin-bottom:25px;">
            <h2 style="color:#1565c0;">MGU Library</h2>
            <h3 style="color:#2c3e50;">Grammarly Premium Application</h3>
            <p class="text-muted mb-0">Submit your application online for review by the library.</p>
        </div>

        <?php echo $message; ?>

        <form method="post" enctype="multipart/form-data" id="form" novalidate autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(mgu_form_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
            <div class="form-grid">
                <div class="field">
                    <label>Name *</label>
                    <input type="text" name="name" required value="<?php echo htmlspecialchars($form['name']); ?>">
                    <span class="error"><?php echo htmlspecialchars($errors['name'] ?? ''); ?></span>
                </div>

                <div class="field">
                    <label>Email ID *</label>
                    <input type="email" name="email" required value="<?php echo htmlspecialchars($form['email']); ?>">
                    <span class="error"><?php echo htmlspecialchars($errors['email'] ?? ''); ?></span>
                </div>

                <div class="field">
                    <label>Department *</label>
                    <select name="department" id="dept" onchange="toggleDept()" required>
                        <option value="">Select</option>
                        <option value="School of Computer Sciences" <?php echo $form['department'] === 'School of Computer Sciences' ? 'selected' : ''; ?>>School of Computer Sciences</option>
                        <option value="School of Data Analytics" <?php echo $form['department'] === 'School of Data Analytics' ? 'selected' : ''; ?>>School of Data Analytics</option>
                        <option value="Others" <?php echo $form['department'] === 'Others' ? 'selected' : ''; ?>>Others</option>
                    </select>
                    <span class="error"><?php echo htmlspecialchars($errors['department'] ?? ''); ?></span>
                </div>

                <div class="field full" id="otherDept" style="display:none;">
                    <label>Specify Department *</label>
                    <input type="text" name="other_department" value="<?php echo htmlspecialchars($form['other_department']); ?>">
                    <span class="error"><?php echo htmlspecialchars($errors['other_department'] ?? ''); ?></span>
                </div>

                <div class="field full">
                    <label>Institution *</label>
                    <input type="text" name="institution" required value="<?php echo htmlspecialchars($form['institution']); ?>">
                    <span class="error"><?php echo htmlspecialchars($errors['institution'] ?? ''); ?></span>
                </div>

                <div class="field full">
                    <label>Programme *</label>
                    <select name="programme" id="prog" onchange="toggleProg()" required>
                        <option value="">Select</option>
                        <option value="PG" <?php echo $form['programme'] === 'PG' ? 'selected' : ''; ?>>PG</option>
                        <option value="PhD" <?php echo $form['programme'] === 'PhD' ? 'selected' : ''; ?>>PhD</option>
                        <option value="Others" <?php echo $form['programme'] === 'Others' ? 'selected' : ''; ?>>Others</option>
                    </select>
                    <span class="error"><?php echo htmlspecialchars($errors['programme'] ?? ''); ?></span>
                </div>

                <div class="field full" id="otherProg" style="display:none;">
                    <label>Specify Programme *</label>
                    <input type="text" name="other_programme" value="<?php echo htmlspecialchars($form['other_programme']); ?>">
                    <span class="error"><?php echo htmlspecialchars($errors['other_programme'] ?? ''); ?></span>
                </div>

                <div class="field full">
                    <label>Permanent Address *</label>
                    <textarea name="address" required><?php echo htmlspecialchars($form['address']); ?></textarea>
                    <span class="error"><?php echo htmlspecialchars($errors['address'] ?? ''); ?></span>
                </div>

                <div class="field">
                    <label>Mobile Number *</label>
                    <input type="hidden" id="phone_verified" name="phone_verified" value="<?php echo htmlspecialchars($form['phone_verified']); ?>">
                    <input type="hidden" id="verified_phone" name="verified_phone" value="<?php echo htmlspecialchars($form['verified_phone']); ?>">
                    <input type="hidden" id="phone" name="phone" value="<?php echo htmlspecialchars($form['phone']); ?>">
                    <input type="hidden" id="phone_country_code" name="phone_country_code" value="<?php echo htmlspecialchars($form['phone_country_code']); ?>">
                    <input type="hidden" id="phone_country_iso" name="phone_country_iso" value="<?php echo htmlspecialchars($form['phone_country_iso']); ?>">
                    <div class="phone-field-shell">
                        <select id="phone_country_select" required>
                            <option value="">🌐 Code</option>
                        </select>
                        <input type="tel" id="phone_local" name="phone_local" required value="<?php echo htmlspecialchars($form['phone_local']); ?>" autocomplete="tel" placeholder="Enter mobile number">
                    </div>
                    <div class="d-flex align-items-center flex-wrap mt-2" style="gap: 10px;">
                        <button type="button" id="verifyPhoneButton" class="btn btn-outline-primary btn-sm">Verify Number</button>
                        <span id="phoneVerifyStatus" class="small font-weight-bold"></span>
                    </div>
                    <span class="error"><?php echo htmlspecialchars($errors['phone'] ?? ''); ?></span>
                </div>

                <div class="field">
                    <label>Membership Number *</label>
                    <input type="text" name="membership" required value="<?php echo htmlspecialchars($form['membership']); ?>">
                    <span class="error"><?php echo htmlspecialchars($errors['membership'] ?? ''); ?></span>
                </div>

                <div class="field">
                    <label>Upload Signature *</label>
                    <div class="file-box">
                        <input type="file" name="signature" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                    <span class="error"><?php echo htmlspecialchars($errors['signature'] ?? ''); ?></span>
                </div>

                <div class="field">
                    <label>Recommendation Letter *</label>
                    <div class="file-box">
                        <input type="file" name="recommend" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                    <span class="error"><?php echo htmlspecialchars($errors['recommend'] ?? ''); ?></span>
                </div>
            </div>

            <div class="note">
                <b>Declaration:</b><br>
                I hereby declare that the information is correct.

                <div class="checkbox-container">
                    <input type="checkbox" id="agree">
                    <label for="agree" style="margin: 0;">I Agree</label>
                </div>

                <span class="error" id="agreeError"></span>
            </div>

            <div style="text-align:center;margin-top:20px;">
                <button type="submit" class="submit-button">Submit</button>
            </div>
        </form>
    </div>
</section>

<script>
<?php if (isset($_GET['submitted']) && $_GET['submitted'] === '1'): ?>
alert("Application Submitted Successfully!");
<?php endif; ?>

function toggleDept() {
    var field = document.getElementById("otherDept");
    var select = document.getElementById("dept");
    field.style.display = select.value === "Others" ? "block" : "none";
}

function toggleProg() {
    var field = document.getElementById("otherProg");
    var select = document.getElementById("prog");
    field.style.display = select.value === "Others" ? "block" : "none";
}

var phoneInput = document.getElementById("phone_local");
var phoneCountrySelect = document.getElementById("phone_country_select");
var phoneHiddenInput = document.getElementById("phone");
var phoneCountryCodeInput = document.getElementById("phone_country_code");
var phoneCountryIsoInput = document.getElementById("phone_country_iso");
var phoneVerifiedInput = document.getElementById("phone_verified");
var verifiedPhoneInput = document.getElementById("verified_phone");
var verifyPhoneButton = document.getElementById("verifyPhoneButton");
var phoneVerifyStatus = document.getElementById("phoneVerifyStatus");
var phoneError = document.querySelector("input[name='phone_local']").parentElement.parentElement.querySelector(".error");

var countryData = [
    { iso: "af", code: "+93", label: "🇦🇫 Afghanistan (+93)" },
    { iso: "al", code: "+355", label: "🇦🇱 Albania (+355)" },
    { iso: "dz", code: "+213", label: "🇩🇿 Algeria (+213)" },
    { iso: "ad", code: "+376", label: "🇦🇩 Andorra (+376)" },
    { iso: "ao", code: "+244", label: "🇦🇴 Angola (+244)" },
    { iso: "ag", code: "+1-268", label: "🇦🇬 Antigua and Barbuda (+1-268)" },
    { iso: "ar", code: "+54", label: "🇦🇷 Argentina (+54)" },
    { iso: "am", code: "+374", label: "🇦🇲 Armenia (+374)" },
    { iso: "au", code: "+61", label: "🇦🇺 Australia (+61)" },
    { iso: "at", code: "+43", label: "🇦🇹 Austria (+43)" },
    { iso: "az", code: "+994", label: "🇦🇿 Azerbaijan (+994)" },
    { iso: "bs", code: "+1-242", label: "🇧🇸 Bahamas (+1-242)" },
    { iso: "bh", code: "+973", label: "🇧🇭 Bahrain (+973)" },
    { iso: "bd", code: "+880", label: "🇧🇩 Bangladesh (+880)" },
    { iso: "bb", code: "+1-246", label: "🇧🇧 Barbados (+1-246)" },
    { iso: "by", code: "+375", label: "🇧🇾 Belarus (+375)" },
    { iso: "be", code: "+32", label: "🇧🇪 Belgium (+32)" },
    { iso: "bz", code: "+501", label: "🇧🇿 Belize (+501)" },
    { iso: "bj", code: "+229", label: "🇧🇯 Benin (+229)" },
    { iso: "bt", code: "+975", label: "🇧🇹 Bhutan (+975)" },
    { iso: "bo", code: "+591", label: "🇧🇴 Bolivia (+591)" },
    { iso: "ba", code: "+387", label: "🇧🇦 Bosnia and Herzegovina (+387)" },
    { iso: "bw", code: "+267", label: "🇧🇼 Botswana (+267)" },
    { iso: "br", code: "+55", label: "🇧🇷 Brazil (+55)" },
    { iso: "bn", code: "+673", label: "🇧🇳 Brunei (+673)" },
    { iso: "bg", code: "+359", label: "🇧🇬 Bulgaria (+359)" },
    { iso: "bf", code: "+226", label: "🇧🇫 Burkina Faso (+226)" },
    { iso: "bi", code: "+257", label: "🇧🇮 Burundi (+257)" },
    { iso: "kh", code: "+855", label: "🇰🇭 Cambodia (+855)" },
    { iso: "cm", code: "+237", label: "🇨🇲 Cameroon (+237)" },
    { iso: "ca", code: "+1", label: "🇨🇦 Canada (+1)" },
    { iso: "cv", code: "+238", label: "🇨🇻 Cape Verde (+238)" },
    { iso: "cf", code: "+236", label: "🇨🇫 Central African Republic (+236)" },
    { iso: "td", code: "+235", label: "🇹🇩 Chad (+235)" },
    { iso: "cl", code: "+56", label: "🇨🇱 Chile (+56)" },
    { iso: "cn", code: "+86", label: "🇨🇳 China (+86)" },
    { iso: "co", code: "+57", label: "🇨🇴 Colombia (+57)" },
    { iso: "km", code: "+269", label: "🇰🇲 Comoros (+269)" },
    { iso: "cg", code: "+242", label: "🇨🇬 Congo (+242)" },
    { iso: "cd", code: "+243", label: "🇨🇩 Congo, DR (+243)" },
    { iso: "cr", code: "+506", label: "🇨🇷 Costa Rica (+506)" },
    { iso: "ci", code: "+225", label: "🇨🇮 Côte d’Ivoire (+225)" },
    { iso: "hr", code: "+385", label: "🇭🇷 Croatia (+385)" },
    { iso: "cu", code: "+53", label: "🇨🇺 Cuba (+53)" },
    { iso: "cy", code: "+357", label: "🇨🇾 Cyprus (+357)" },
    { iso: "cz", code: "+420", label: "🇨🇿 Czech Republic (+420)" },
    { iso: "dk", code: "+45", label: "🇩🇰 Denmark (+45)" },
    { iso: "dj", code: "+253", label: "🇩🇯 Djibouti (+253)" },
    { iso: "dm", code: "+1-767", label: "🇩🇲 Dominica (+1-767)" },
    { iso: "do", code: "+1-809", label: "🇩🇴 Dominican Republic (+1-809)" },
    { iso: "ec", code: "+593", label: "🇪🇨 Ecuador (+593)" },
    { iso: "eg", code: "+20", label: "🇪🇬 Egypt (+20)" },
    { iso: "sv", code: "+503", label: "🇸🇻 El Salvador (+503)" },
    { iso: "gq", code: "+240", label: "🇬🇶 Equatorial Guinea (+240)" },
    { iso: "er", code: "+291", label: "🇪🇷 Eritrea (+291)" },
    { iso: "ee", code: "+372", label: "🇪🇪 Estonia (+372)" },
    { iso: "sz", code: "+268", label: "🇸🇿 Eswatini (+268)" },
    { iso: "et", code: "+251", label: "🇪🇹 Ethiopia (+251)" },
    { iso: "fj", code: "+679", label: "🇫🇯 Fiji (+679)" },
    { iso: "fi", code: "+358", label: "🇫🇮 Finland (+358)" },
    { iso: "fr", code: "+33", label: "🇫🇷 France (+33)" },
    { iso: "ga", code: "+241", label: "🇬🇦 Gabon (+241)" },
    { iso: "gm", code: "+220", label: "🇬🇲 Gambia (+220)" },
    { iso: "ge", code: "+995", label: "🇬🇪 Georgia (+995)" },
    { iso: "de", code: "+49", label: "🇩🇪 Germany (+49)" },
    { iso: "gh", code: "+233", label: "🇬🇭 Ghana (+233)" },
    { iso: "gr", code: "+30", label: "🇬🇷 Greece (+30)" },
    { iso: "gd", code: "+1-473", label: "🇬🇩 Grenada (+1-473)" },
    { iso: "gt", code: "+502", label: "🇬🇹 Guatemala (+502)" },
    { iso: "gn", code: "+224", label: "🇬🇳 Guinea (+224)" },
    { iso: "gw", code: "+245", label: "🇬🇼 Guinea-Bissau (+245)" },
    { iso: "gy", code: "+592", label: "🇬🇾 Guyana (+592)" },
    { iso: "ht", code: "+509", label: "🇭🇹 Haiti (+509)" },
    { iso: "hn", code: "+504", label: "🇭🇳 Honduras (+504)" },
    { iso: "hk", code: "+852", label: "🇭🇰 Hong Kong (+852)" },
    { iso: "hu", code: "+36", label: "🇭🇺 Hungary (+36)" },
    { iso: "is", code: "+354", label: "🇮🇸 Iceland (+354)" },
    { iso: "in", code: "+91", label: "🇮🇳 India (+91)" },
    { iso: "id", code: "+62", label: "🇮🇩 Indonesia (+62)" },
    { iso: "ir", code: "+98", label: "🇮🇷 Iran (+98)" },
    { iso: "iq", code: "+964", label: "🇮🇶 Iraq (+964)" },
    { iso: "ie", code: "+353", label: "🇮🇪 Ireland (+353)" },
    { iso: "il", code: "+972", label: "🇮🇱 Israel (+972)" },
    { iso: "it", code: "+39", label: "🇮🇹 Italy (+39)" },
    { iso: "jm", code: "+1-876", label: "🇯🇲 Jamaica (+1-876)" },
    { iso: "jp", code: "+81", label: "🇯🇵 Japan (+81)" },
    { iso: "jo", code: "+962", label: "🇯🇴 Jordan (+962)" },
    { iso: "kz", code: "+7", label: "🇰🇿 Kazakhstan (+7)" },
    { iso: "ke", code: "+254", label: "🇰🇪 Kenya (+254)" },
    { iso: "ki", code: "+686", label: "🇰🇮 Kiribati (+686)" },
    { iso: "kw", code: "+965", label: "🇰🇼 Kuwait (+965)" },
    { iso: "kg", code: "+996", label: "🇰🇬 Kyrgyzstan (+996)" },
    { iso: "la", code: "+856", label: "🇱🇦 Laos (+856)" },
    { iso: "lv", code: "+371", label: "🇱🇻 Latvia (+371)" },
    { iso: "lb", code: "+961", label: "🇱🇧 Lebanon (+961)" },
    { iso: "ls", code: "+266", label: "🇱🇸 Lesotho (+266)" },
    { iso: "lr", code: "+231", label: "🇱🇷 Liberia (+231)" },
    { iso: "ly", code: "+218", label: "🇱🇾 Libya (+218)" },
    { iso: "li", code: "+423", label: "🇱🇮 Liechtenstein (+423)" },
    { iso: "lt", code: "+370", label: "🇱🇹 Lithuania (+370)" },
    { iso: "lu", code: "+352", label: "🇱🇺 Luxembourg (+352)" },
    { iso: "mo", code: "+853", label: "🇲🇴 Macau (+853)" },
    { iso: "mg", code: "+261", label: "🇲🇬 Madagascar (+261)" },
    { iso: "mw", code: "+265", label: "🇲🇼 Malawi (+265)" },
    { iso: "my", code: "+60", label: "🇲🇾 Malaysia (+60)" },
    { iso: "mv", code: "+960", label: "🇲🇻 Maldives (+960)" },
    { iso: "ml", code: "+223", label: "🇲🇱 Mali (+223)" },
    { iso: "mt", code: "+356", label: "🇲🇹 Malta (+356)" },
    { iso: "mh", code: "+692", label: "🇲🇭 Marshall Islands (+692)" },
    { iso: "mr", code: "+222", label: "🇲🇷 Mauritania (+222)" },
    { iso: "mu", code: "+230", label: "🇲🇺 Mauritius (+230)" },
    { iso: "mx", code: "+52", label: "🇲🇽 Mexico (+52)" },
    { iso: "fm", code: "+691", label: "🇫🇲 Micronesia (+691)" },
    { iso: "md", code: "+373", label: "🇲🇩 Moldova (+373)" },
    { iso: "mc", code: "+377", label: "🇲🇨 Monaco (+377)" },
    { iso: "mn", code: "+976", label: "🇲🇳 Mongolia (+976)" },
    { iso: "me", code: "+382", label: "🇲🇪 Montenegro (+382)" },
    { iso: "ma", code: "+212", label: "🇲🇦 Morocco (+212)" },
    { iso: "mz", code: "+258", label: "🇲🇿 Mozambique (+258)" },
    { iso: "mm", code: "+95", label: "🇲🇲 Myanmar (+95)" },
    { iso: "na", code: "+264", label: "🇳🇦 Namibia (+264)" },
    { iso: "nr", code: "+674", label: "🇳🇷 Nauru (+674)" },
    { iso: "np", code: "+977", label: "🇳🇵 Nepal (+977)" },
    { iso: "nl", code: "+31", label: "🇳🇱 Netherlands (+31)" },
    { iso: "nz", code: "+64", label: "🇳🇿 New Zealand (+64)" },
    { iso: "ni", code: "+505", label: "🇳🇮 Nicaragua (+505)" },
    { iso: "ne", code: "+227", label: "🇳🇪 Niger (+227)" },
    { iso: "ng", code: "+234", label: "🇳🇬 Nigeria (+234)" },
    { iso: "kp", code: "+850", label: "🇰🇵 North Korea (+850)" },
    { iso: "mk", code: "+389", label: "🇲🇰 North Macedonia (+389)" },
    { iso: "no", code: "+47", label: "🇳🇴 Norway (+47)" },
    { iso: "om", code: "+968", label: "🇴🇲 Oman (+968)" },
    { iso: "pk", code: "+92", label: "🇵🇰 Pakistan (+92)" },
    { iso: "pw", code: "+680", label: "🇵🇼 Palau (+680)" },
    { iso: "pa", code: "+507", label: "🇵🇦 Panama (+507)" },
    { iso: "pg", code: "+675", label: "🇵🇬 Papua New Guinea (+675)" },
    { iso: "py", code: "+595", label: "🇵🇾 Paraguay (+595)" },
    { iso: "pe", code: "+51", label: "🇵🇪 Peru (+51)" },
    { iso: "ph", code: "+63", label: "🇵🇭 Philippines (+63)" },
    { iso: "pl", code: "+48", label: "🇵🇱 Poland (+48)" },
    { iso: "pt", code: "+351", label: "🇵🇹 Portugal (+351)" },
    { iso: "qa", code: "+974", label: "🇶🇦 Qatar (+974)" },
    { iso: "ro", code: "+40", label: "🇷🇴 Romania (+40)" },
    { iso: "ru", code: "+7", label: "🇷🇺 Russia (+7)" },
    { iso: "rw", code: "+250", label: "🇷🇼 Rwanda (+250)" },
    { iso: "kn", code: "+1-869", label: "🇰🇳 Saint Kitts and Nevis (+1-869)" },
    { iso: "lc", code: "+1-758", label: "🇱🇨 Saint Lucia (+1-758)" },
    { iso: "vc", code: "+1-784", label: "🇻🇨 Saint Vincent and the Grenadines (+1-784)" },
    { iso: "ws", code: "+685", label: "🇼🇸 Samoa (+685)" },
    { iso: "sm", code: "+378", label: "🇸🇲 San Marino (+378)" },
    { iso: "st", code: "+239", label: "🇸🇹 São Tomé and Príncipe (+239)" },
    { iso: "sa", code: "+966", label: "🇸🇦 Saudi Arabia (+966)" },
    { iso: "sn", code: "+221", label: "🇸🇳 Senegal (+221)" },
    { iso: "rs", code: "+381", label: "🇷🇸 Serbia (+381)" },
    { iso: "sc", code: "+248", label: "🇸🇨 Seychelles (+248)" },
    { iso: "sl", code: "+232", label: "🇸🇱 Sierra Leone (+232)" },
    { iso: "sg", code: "+65", label: "🇸🇬 Singapore (+65)" },
    { iso: "sk", code: "+421", label: "🇸🇰 Slovakia (+421)" },
    { iso: "si", code: "+386", label: "🇸🇮 Slovenia (+386)" },
    { iso: "sb", code: "+677", label: "🇸🇧 Solomon Islands (+677)" },
    { iso: "so", code: "+252", label: "🇸🇴 Somalia (+252)" },
    { iso: "za", code: "+27", label: "🇿🇦 South Africa (+27)" },
    { iso: "kr", code: "+82", label: "🇰🇷 South Korea (+82)" },
    { iso: "ss", code: "+211", label: "🇸🇸 South Sudan (+211)" },
    { iso: "es", code: "+34", label: "🇪🇸 Spain (+34)" },
    { iso: "lk", code: "+94", label: "🇱🇰 Sri Lanka (+94)" },
    { iso: "sd", code: "+249", label: "🇸🇩 Sudan (+249)" },
    { iso: "sr", code: "+597", label: "🇸🇷 Suriname (+597)" },
    { iso: "se", code: "+46", label: "🇸🇪 Sweden (+46)" },
    { iso: "ch", code: "+41", label: "🇨🇭 Switzerland (+41)" },
    { iso: "sy", code: "+963", label: "🇸🇾 Syria (+963)" },
    { iso: "tw", code: "+886", label: "🇹🇼 Taiwan (+886)" },
    { iso: "tj", code: "+992", label: "🇹🇯 Tajikistan (+992)" },
    { iso: "tz", code: "+255", label: "🇹🇿 Tanzania (+255)" },
    { iso: "th", code: "+66", label: "🇹🇭 Thailand (+66)" },
    { iso: "tl", code: "+670", label: "🇹🇱 Timor-Leste (+670)" },
    { iso: "tg", code: "+228", label: "🇹🇬 Togo (+228)" },
    { iso: "to", code: "+676", label: "🇹🇴 Tonga (+676)" },
    { iso: "tt", code: "+1-868", label: "🇹🇹 Trinidad and Tobago (+1-868)" },
    { iso: "tn", code: "+216", label: "🇹🇳 Tunisia (+216)" },
    { iso: "tr", code: "+90", label: "🇹🇷 Turkey (+90)" },
    { iso: "tm", code: "+993", label: "🇹🇲 Turkmenistan (+993)" },
    { iso: "tv", code: "+688", label: "🇹🇻 Tuvalu (+688)" },
    { iso: "ug", code: "+256", label: "🇺🇬 Uganda (+256)" },
    { iso: "ua", code: "+380", label: "🇺🇦 Ukraine (+380)" },
    { iso: "ae", code: "+971", label: "🇦🇪 United Arab Emirates (+971)" },
    { iso: "gb", code: "+44", label: "🇬🇧 United Kingdom (+44)" },
    { iso: "us", code: "+1", label: "🇺🇸 United States (+1)" },
    { iso: "uy", code: "+598", label: "🇺🇾 Uruguay (+598)" },
    { iso: "uz", code: "+998", label: "🇺🇿 Uzbekistan (+998)" },
    { iso: "vu", code: "+678", label: "🇻🇺 Vanuatu (+678)" },
    { iso: "va", code: "+379", label: "🇻🇦 Vatican City (+379)" },
    { iso: "ve", code: "+58", label: "🇻🇪 Venezuela (+58)" },
    { iso: "vn", code: "+84", label: "🇻🇳 Vietnam (+84)" },
    { iso: "ye", code: "+967", label: "🇾🇪 Yemen (+967)" },
    { iso: "zm", code: "+260", label: "🇿🇲 Zambia (+260)" },
    { iso: "zw", code: "+263", label: "🇿🇼 Zimbabwe (+263)" }
];

function populateCountryOptions() {
    var selectedIso = phoneCountryIsoInput.value.toLowerCase();
    countryData.forEach(function (country) {
        var option = document.createElement("option");
        option.value = country.iso;
        option.textContent = country.label;
        option.setAttribute("data-code", country.code);
        if (selectedIso && selectedIso === country.iso) {
            option.selected = true;
        }
        phoneCountrySelect.appendChild(option);
    });
}

populateCountryOptions();

function syncPhoneHiddenFields() {
    var selectedOption = phoneCountrySelect.options[phoneCountrySelect.selectedIndex];
    var dialCode = selectedOption && selectedOption.value ? (selectedOption.getAttribute("data-code") || "") : "";
    var normalizedDialCode = dialCode ? "+" + dialCode.replace(/[^\d]/g, "") : "";
    var digitsOnly = phoneInput.value.replace(/[^\d]/g, "");

    phoneInput.value = digitsOnly;
    phoneCountryCodeInput.value = normalizedDialCode;
    phoneCountryIsoInput.value = selectedOption && selectedOption.value ? selectedOption.value : "";
    phoneHiddenInput.value = phoneCountryCodeInput.value && digitsOnly ? phoneCountryCodeInput.value + digitsOnly : "";
}

function isValidInternationalPhone() {
    var digitsOnly = phoneInput.value.replace(/[^\d]/g, "");
    var dialDigits = phoneCountryCodeInput.value.replace(/[^\d]/g, "");
    if (!phoneCountryIsoInput.value || !dialDigits || !digitsOnly) {
        return false;
    }
    return /^[1-9]\d{0,3}$/.test(dialDigits) && /^\d{4,15}$/.test(digitsOnly);
}

function resetPhoneVerification() {
    phoneVerifiedInput.value = "0";
    verifiedPhoneInput.value = "";
    phoneHiddenInput.value = "";
    phoneVerifyStatus.textContent = "";
    phoneVerifyStatus.style.color = "";
}

function setPhoneVerified() {
    syncPhoneHiddenFields();
    phoneVerifiedInput.value = "1";
    verifiedPhoneInput.value = phoneHiddenInput.value;
    phoneVerifyStatus.textContent = "Number verified";
    phoneVerifyStatus.style.color = "#1e7e34";
}

phoneInput.addEventListener("input", function () {
    resetPhoneVerification();
    syncPhoneHiddenFields();
});

phoneCountrySelect.addEventListener("change", function () {
    resetPhoneVerification();
    syncPhoneHiddenFields();
});

verifyPhoneButton.addEventListener("click", function () {
    syncPhoneHiddenFields();
    if (!phoneCountryIsoInput.value) {
        phoneError.textContent = "Please select a country";
        resetPhoneVerification();
        return;
    }
    if (!phoneInput.value.trim()) {
        phoneError.textContent = "Mobile required";
        resetPhoneVerification();
        return;
    }
    if (!isValidInternationalPhone()) {
        phoneError.textContent = "Enter a valid mobile number with country code";
        resetPhoneVerification();
        return;
    }
    phoneError.textContent = "";
    setPhoneVerified();
});

syncPhoneHiddenFields();

if (phoneVerifiedInput.value === "1" && verifiedPhoneInput.value !== "" && verifiedPhoneInput.value === phoneHiddenInput.value && isValidInternationalPhone()) {
    setPhoneVerified();
}

document.getElementById("form").addEventListener("submit", function (e) {
    var agree = document.getElementById("agree");
    var agreeError = document.getElementById("agreeError");
    syncPhoneHiddenFields();
    if (!agree.checked) {
        agreeError.innerText = "You must accept declaration";
        e.preventDefault();
    } else {
        agreeError.innerText = "";
    }

    if (!phoneInput.value.trim()) {
        phoneError.textContent = "Mobile required";
        e.preventDefault();
    } else if (!phoneCountryIsoInput.value) {
        phoneError.textContent = "Please select a country";
        e.preventDefault();
    } else if (!isValidInternationalPhone()) {
        phoneError.textContent = "Enter a valid mobile number with country code";
        e.preventDefault();
    } else if (phoneVerifiedInput.value !== "1" || verifiedPhoneInput.value !== phoneHiddenInput.value) {
        phoneError.textContent = "Please verify the mobile number";
        e.preventDefault();
    } else {
        phoneError.textContent = "";
    }
});

toggleDept();
toggleProg();
</script>

<?php include 'footer.php'; ?>
