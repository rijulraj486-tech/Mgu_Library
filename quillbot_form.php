<?php
$body_class = 'page-quillbot page-quillbot-form';
require_once 'header.php';
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/quillbot_applications.php';

try {
    ensure_quillbot_applications_table($pdo);
} catch (PDOException $exception) {
    error_log('QuillBot application schema check failed: ' . $exception->getMessage());
}

$success = false;
$errors=[];

$depts = [
"School of Behavioural Sciences","School of Biosciences","School of Chemical Sciences",
"School of Computer Sciences","School of Distance Education","School of Environmental Sciences",
"School of Gandhian Thought and Development Studies","School of International Relations and Politics",
"School of Indian Legal Thought","School of Letters","School of Management and Business Studies",
"School of Pure and Applied Physics","School of Pedagogical Sciences","School of Social Sciences",
"School of Tourism Studies","School of Physical Education and Sports Sciences",
"Department of Lifelong Learning and Extension","Department of Printing and Publishing",
"School of Mathematics and Statistics","School of Artificial Intelligence and Robotics",
"School of Nanoscience and Nanotechnology","School of Energy Materials",
"School of Food Science and Technology","School of Data Analytics","School of Gender Studies",
"School of Polymer Science and Technology","Department of Geology","K. N. Raj School of Economics",
"Institute for Integrated Programmes and Research in Basic Sciences",
"Institute for Multidisciplinary Programmes in Social Sciences","others"
];

if($_SERVER["REQUEST_METHOD"]=="POST"){
    mgu_require_form_csrf();

$name=trim($_POST['name'] ?? "");
$department=trim($_POST['department'] ?? "");
$institution=trim($_POST['institution'] ?? "");
$research=trim($_POST['research'] ?? "");
$address=trim($_POST['address'] ?? "");
$email=trim($_POST['email'] ?? "");
$phone=trim($_POST['phone'] ?? "");
$membership=trim($_POST['membership'] ?? "");

/* VALIDATION */
if($name=="") $errors['name']="Required";
if($department=="") $errors['department']="Required";
if($institution=="") $errors['institution']="Required";
if($research=="") $errors['research']="Required";
if($address=="") $errors['address']="Required";

if($email=="") $errors['email']="Required";
elseif(!filter_var($email,FILTER_VALIDATE_EMAIL))
$errors['email']="Invalid Email";

if($phone=="") $errors['phone']="Required";
if($membership=="") $errors['membership']="Required";

/* INSERT */
if(empty($errors)){
$sql="INSERT INTO quillbot_applications
(name,department,institution,research_centre,address,email,mobile,membership)
VALUES (?,?,?,?,?,?,?,?)";

$stmt=$pdo->prepare($sql);
$stmt->execute([
$name,$department,$institution,$research,$address,$email,$phone,$membership
]);

$success = true;
}
}
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@18.1.1/build/css/intlTelInput.css"/>
<script src="https://cdn.jsdelivr.net/npm/intl-tel-input@18.1.1/build/js/intlTelInput.min.js"></script>

<style>
.form-card{max-width:950px;margin:40px auto;background:#fff;padding:40px;border-radius:15px;box-shadow:0 15px 40px rgba(0,0,0,0.15);}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;}
.full{grid-column:1/-1;}
.field{display:flex;flex-direction:column;}
label{font-weight:600;margin-bottom:6px;}

input,textarea,select{
width:100%;
padding:12px;
border-radius:8px;
border:1px solid #ccc;
transition:0.3s;
}

input:focus,textarea:focus,select:focus{
border-color:#1a73e8;
box-shadow:0 0 5px rgba(26,115,232,0.3);
outline:none;
}

/* custom select arrow */
.select-box{position:relative;}
.select-box::after{
/* content:"▼"; */
position:absolute;
right:12px;
top:50%;
transform:translateY(-50%);
font-size:12px;
color:#555;
pointer-events:none;
}

.error{color:red;font-size:12px;margin-top:4px;min-height:16px;}

button{
background:linear-gradient(45deg,#1a73e8,#0d47a1);
color:#fff;
padding:12px 40px;
border:none;
border-radius:30px;
cursor:pointer;
}

@media(max-width:768px){.form-grid{grid-template-columns:1fr;}}
</style>

<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">QuillBot Premium Form</h1>
                <p class="text-white link-nav">
                    <a href="index.php">Home</a>
                    <span class="lnr lnr-arrow-right"></span>
                    <a href="quillbot_premium.php">QuillBot Premium</a>
                    <span class="lnr lnr-arrow-right"></span>
                    <a href="quillbot_form.php">Application Form</a>
                </p>
            </div>
        </div>
    </div>
</section>

<section style="padding: 40px 15px 60px;">
<div class="form-card">

<div style="text-align:center;margin-bottom:20px;">
<h2 style="color:#1565c0;">MGU Library</h2>
<h3 style="color:#2c3e50;">QuillBot Premium Application</h3>
<p style="color:#666;">(Research Scholars Only)</p>
</div>

<form method="post" id="form">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(mgu_form_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

<div class="form-grid">

<div class="field">
<label>Name *</label>
<input type="text" name="name">
<span class="error"></span>
</div>

<div class="field">
<label>University Department/School *</label>

<div class="select-box">
<select name="department">
<option value="">Select</option>

<?php
foreach($depts as $d){
echo "<option value='".htmlspecialchars($d)."'>".htmlspecialchars($d)."</option>";
}
?>

</select>
</div>

<span class="error"></span>
</div>

<div class="field full">
<label>Institution / College *</label>
<input type="text" name="institution">
<span class="error"></span>
</div>

<div class="field full">
<label>Research Centre *</label>
<input type="text" name="research">
<span class="error"></span>
</div>

<div class="field full">
<label>Institutional Address *</label>
<textarea name="address"></textarea>
<span class="error"></span>
</div>

<div class="field">
<label>Email *</label>
<input type="email" name="email">
<span class="error"></span>
</div>

<div class="field">
<label>Mobile Number *</label>
<input type="tel" id="phone" name="phone">
<span class="error"></span>
</div>

<div class="field full">
<label>Library Membership Number *</label>
<input type="text" name="membership">
<span class="error"></span>
</div>

</div>

<div style="text-align:center;margin-top:20px;">
<button type="submit">Submit</button>
</div>

</form>
</div>
</section>

<script>

// SUCCESS
<?php if($success): ?>
alert("Application Submitted Successfully!");
<?php endif; ?>

// ================= PHONE =================
const phoneInput = document.querySelector("#phone");

const iti = window.intlTelInput(phoneInput, {
    initialCountry: "in",
    separateDialCode: true,
    preferredCountries: ["in","us","gb","ae"],
    utilsScript: "https://cdn.jsdelivr.net/npm/intl-tel-input@18.1.1/build/js/utils.js"
});

// ================= UPPERCASE =================
document.querySelectorAll("input[type=text], textarea").forEach(el=>{
    el.addEventListener("input",()=> el.value = el.value.toUpperCase());
});

// ================= ERROR FUNCTIONS =================
function showError(input,msg){
    if(input.nextElementSibling){
        input.nextElementSibling.innerText = msg;
    }
}
function clearError(input){
    if(input.nextElementSibling){
        input.nextElementSibling.innerText = "";
    }
}

// ================= INSTANT VALIDATION (ON BLUR) =================
document.querySelectorAll("input,textarea,select").forEach(el=>{

    el.addEventListener("blur",()=>{

        if(el.value.trim() === ""){
            showError(el,"Required");
        } else {
            clearError(el);
        }

    });

});

// ================= EMAIL VALIDATION =================
const emailField = document.querySelector("input[name='email']");

emailField.addEventListener("blur",()=>{
    let val = emailField.value.trim();
    if(val !== "" && !/^\S+@\S+\.\S+$/.test(val)){
        showError(emailField,"Invalid Email");
    }
});

// ================= PHONE VALIDATION =================
phoneInput.addEventListener("input",()=>{
    phoneInput.value = phoneInput.value.replace(/[^0-9]/g,"");
});

phoneInput.addEventListener("blur",()=>{
    if(phoneInput.value.trim() === ""){
        showError(phoneInput,"Required");
    } 
    else if(!iti.isValidNumber()){
        showError(phoneInput,"Invalid number");
    } 
    else{
        clearError(phoneInput);
    }
});

// ================= SUBMIT VALIDATION (POPUP) =================
document.getElementById("form").addEventListener("submit", function(e){

    let fields = [
        {el: document.querySelector("input[name='name']"), msg:"Please enter Name"},
        {el: document.querySelector("select[name='department']"), msg:"Please select Department"},
        {el: document.querySelector("input[name='institution']"), msg:"Please enter Institution"},
        {el: document.querySelector("input[name='research']"), msg:"Please enter Research Centre"},
        {el: document.querySelector("textarea[name='address']"), msg:"Please enter Address"},
        {el: document.querySelector("input[name='email']"), msg:"Please enter Email"},
        {el: phoneInput, msg:"Please enter Mobile Number"},
        {el: document.querySelector("input[name='membership']"), msg:"Please enter Membership Number"}
    ];

    // check empty fields one by one
    for(let f of fields){
        if(!f.el.value || f.el.value.trim() === ""){
            alert(f.msg);
            f.el.focus();
            e.preventDefault();
            return;
        }
    }

    // email validation
    let email = emailField.value;
    if(!/^\S+@\S+\.\S+$/.test(email)){
        alert("Please enter a valid Email");
        emailField.focus();
        e.preventDefault();
        return;
    }

    // phone validation
    if(!iti.isValidNumber()){
        alert("Please enter a valid Mobile Number");
        phoneInput.focus();
        e.preventDefault();
        return;
    }

});
</script>

<?php include 'footer.php'; ?>
