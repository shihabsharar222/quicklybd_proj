<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Seller Login / Signup</title>
    <link rel="icon" type="image/png" href="img/only-logo.png">
    <style>
        :root {
            --card-bg: rgba(255, 255, 255, 0.08);
            --glass: rgba(255, 255, 255, 0.06);
            --accent: 255, 120, 255;
        }

        * {
            box-sizing: border-box
        }

        html,
        body {
            height: 100%
        }

        body {
            margin: 0;
            font-family: Inter, system-ui, Segoe UI, Roboto, Helvetica, Arial, sans-serif;
            background-image:
                linear-gradient(180deg, rgba(255, 255, 255, 0.03), rgba(255, 255, 255, 0.02)),
                linear-gradient(135deg, rgba(15, 23, 42, 0.85), rgba(8, 18, 38, 0.85)),
                url("img/big-bg.png") !important;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            display: flex;
            min-height: 100vh;
            color: #E6EEF8;
            padding-bottom: 20px;
        }

        .page {
            background: transparent !important;
            width: 100%;
            max-width: 980px;
            padding: 40px;
            margin: auto; 
        }

        .card {
            width: 100%;
            max-width: 480px;
            margin: 0 auto;
            padding: 28px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.02);
            backdrop-filter: blur(8px);
            box-shadow: 0 6px 30px rgba(2, 6, 23, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(8px);
        }

        .card-header {
            margin-bottom: 18px
        }

        .card-header h1 {
            margin: 0;
            font-size: 22px
        }

        .card-header .sub {
            margin: 6px 0 0;
            color: rgba(230, 238, 248, 0.7);
            font-size: 13px
        }


        .form {
            display: block
        }

        .field {
            display: block;
            margin: 10px 0
        }

        .field span {
            display: block;
            font-size: 13px;
            margin-bottom: 6px;
            color: rgba(230, 238, 248, 0.75)
        }

        .field input,
        .field select {
            width: 100%;
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.06);
            background: rgba(10, 16, 28, 0.6);
            color: inherit;
            font-size: 14px;
            outline: none;
        }

        .field input:focus {
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.5), 0 0 0 3px rgba(var(--accent), 0.06)
        }


        .row {
            display: flex;
            align-items: center;
            margin-top: 14px
        }

        .row.between {
            justify-content: space-between
        }

        a {
            color: rgba(255, 255, 255, 0.85);
            text-decoration: none
        }

        a:hover {
            text-decoration: underline
        }

        .btn {
            padding: 10px 14px;
            border-radius: 10px;
            border: none;
            background: transparent;
            color: inherit;
            cursor: pointer
        }

        .btn.primary {
            background: linear-gradient(90deg, rgba(120, 50, 255, 0.9), rgba(0, 200, 255, 0.9));
            color: #061226;
            font-weight: 600
        }

        .divider {
            margin: 16px 0;
            text-align: center;
            color: rgba(230, 238, 248, 0.6)
        }

        .muted {
            color: rgba(230, 238, 248, 0.65)
        }

        .small {
            font-size: 13px
        }

        .hidden {
            display: none
        }

        .status {
            margin-top: 12px;
            font-size: 14px;
            min-height: 20px
        }

        .foot {
            text-align: center;
            color: rgba(230, 238, 248, 0.4);
            margin-top: 20px
        }


        @media(max-width:520px) {
            .card {
                padding: 20px;
                border-radius: 12px
            }
        }

        .step-hidden {
            display: none !important;
        }

        .phone-group {
            display: flex;
            align-items: center;
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid #30363d;
            border-radius: 6px;
            overflow: hidden;
            color: #c9d1d9;
        }

        .phone-prefix {
            background-color: #21262d;
            color: #8b949e;
            padding: 12px;
            font-weight: 500;
            font-size: 14px;
            border-right: 1px solid #30363d;
            user-select: none;
        }

        .phone-group input {
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
            background: transparent !important;
            color: #fff !important;
            width: 100%;
            padding: 12px;
            font-family: inherit;
        }

        .field select {
            width: 100%;
            padding: 12px;
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid #30363d;
            border-radius: 6px;
            outline: none;
            color: #fff;
            font-family: inherit;
            font-size: inherit;
            cursor: pointer;
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url("data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%23c9d1d9%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13-5.4H18.4c-5%200-9.3%201.8-12.9%205.4A17.6%2017.6%200%200%200%200%2082.2c0%205%201.8%209.3%205.4%2012.9l128%20127.9c3.6%203.6%207.8%205.4%2012.8%205.4s9.2-1.8%2012.8-5.4L287%2095c3.5-3.5%205.4-7.8%205.4-12.8%200-5-1.9-9.2-5.5-12.8z%22%2F%3E%3C%2Fsvg%3E");
            background-repeat: no-repeat;
            background-position: right 12px top 50%;
            background-size: 10px auto;
        }

        .field select option {
            background-color: #161b22;
            color: #fff;
        }

        .field select:disabled {
            background-color: rgba(255, 255, 255, 0.05);
            color: #666;
            cursor: not-allowed;
        }

        .phone-group:focus-within,
        .field select:focus {
            border-color: #58a6ff;
        }
    </style>
</head>

<body>
    <main class="page">
        <div class="card">
            <div class="card-header">
                <h1 id="form-title">Seller Login</h1>
                <p class="sub">Login to manage your shop dashboard</p>
            </div>

            <div id="form-wrapper">
                <form id="login-form" class="form" autocomplete="off">
                    <label class="field">
                        <span>Email</span>
                        <input type="email" name="email" required />
                    </label>

                    <label class="field">
                        <span>Password</span>
                        <input type="password" name="password" required minlength="6" />
                    </label>

                    <div class="row between">
                        <a href="#" id="show-forgot">Forgot password?</a>
                        <button type="submit" class="btn primary">Login</button>
                    </div>

                    <div class="divider">or</div>

                    <div class="muted small">
                        Don't have a seller account? <a href="#" id="switch-to-signup">Sign up</a>
                    </div>
                </form>

                <form id="signup-form" class="form hidden" autocomplete="off">
                    <label class="field"><span>Full Name</span><input name="fullname" required /></label>
                    <label class="field"><span>Shop Name</span><input name="shop_name" required /></label>
                    <label class="field"><span>Date of Birth</span><input type="date" name="dob" required /></label>
                    <label class="field"><span>Email</span><input type="email" name="email" required /></label>
                    <label class="field"><span>Shop Address</span><input name="address" required /></label>

                    <label class="field">
                        <span>Division</span>
                        <select name="division" id="division-select" required>
                            <option value="" disabled selected>Select Division</option>
                            <option value="Barishal">Barishal</option>
                            <option value="Chattogram">Chattogram</option>
                            <option value="Dhaka">Dhaka</option>
                            <option value="Khulna">Khulna</option>
                            <option value="Mymensingh">Mymensingh</option>
                            <option value="Rajshahi">Rajshahi</option>
                            <option value="Rangpur">Rangpur</option>
                            <option value="Sylhet">Sylhet</option>
                        </select>
                    </label>

                    <label class="field"><span>City (District)</span>
                        <select name="city" id="city-select" required disabled>
                            <option value="" disabled selected>Select Division First</option>
                        </select>
                    </label>

                    <label class="field"><span>Contact Number</span>
                        <div class="phone-group">
                            <div class="phone-prefix">+88</div>
                            <input name="contact" type="tel" placeholder="01XXXXXXXXX" pattern="01[3-9][0-9]{8}" maxlength="11" minlength="11" required title="Please enter a valid 11-digit BD mobile number starting with 01" />
                        </div>
                    </label>

                    <label class="field"><span>Password</span><input type="password" name="password" required minlength="6" /></label>

                    <div class="row between">
                        <a href="#" id="switch-to-login">Already have an account?</a>
                        <button type="submit" class="btn primary">Sign Up</button>
                    </div>
                </form>

                <form id="forgot-form" class="form hidden" autocomplete="off">

                    <div id="forgot-step-1">
                        <p class="muted">Enter your Seller Email to receive an OTP.</p>
                        <label class="field"><span>Email</span><input type="email" name="email" id="reset-email" required /></label>
                    </div>

                    <div id="forgot-step-2" class="step-hidden">
                        <p class="muted" style="color: #4CAF50;">OTP Sent! Check your email.</p>
                        <label class="field"><span>Enter OTP</span><input type="text" name="otp" id="reset-otp" placeholder="6-digit code" /></label>
                        <label class="field"><span>New Password</span><input type="password" name="new_password" id="reset-pass" minlength="6" /></label>
                    </div>

                    <div class="row between">
                        <a href="#" id="back-to-login">Back</a>
                        <button type="submit" class="btn primary" id="forgot-submit-btn">Send OTP</button>
                    </div>
                </form>
            </div>

            <div id="status" class="status"></div>
        </div>

        <footer class="foot">&copy; <span id="year"></span> QuicklyBD Seller Portal</footer>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // config & data
            const bdLocations = {
                "Barishal": ["Barguna", "Barishal", "Bhola", "Jhalokathi", "Patuakhali", "Pirojpur"],
                "Chattogram": ["Bandarban", "Brahmanbaria", "Chandpur", "Chattogram", "Cumilla", "Cox's Bazar", "Feni", "Khagrachhari", "Lakshmipur", "Noakhali", "Rangamati"],
                "Dhaka": ["Dhaka", "Faridpur", "Gazipur", "Gopalganj", "Kishoreganj", "Madaripur", "Manikganj", "Munshiganj", "Narayanganj", "Narsingdi", "Rajbari", "Shariatpur", "Tangail"],
                "Khulna": ["Bagerhat", "Chuadanga", "Jashore", "Jhenaidah", "Khulna", "Kushtia", "Magura", "Meherpur", "Narail", "Satkhira"],
                "Mymensingh": ["Jamalpur", "Mymensingh", "Netrokona", "Sherpur"],
                "Rajshahi": ["Bogura", "Joypurhat", "Naogaon", "Natore", "Nawabganj", "Pabna", "Rajshahi", "Sirajganj"],
                "Rangpur": ["Dinajpur", "Gaibandha", "Kurigram", "Lalmonirhat", "Nilphamari", "Panchagarh", "Rangpur", "Thakurgaon"],
                "Sylhet": ["Habiganj", "Moulvibazar", "Sunamganj", "Sylhet"]
            };

            // dom elements
            const els = {
                loginForm: document.getElementById('login-form'),
                signupForm: document.getElementById('signup-form'),
                forgotForm: document.getElementById('forgot-form'),
                step1: document.getElementById('forgot-step-1'),
                step2: document.getElementById('forgot-step-2'),
                forgotBtn: document.getElementById('forgot-submit-btn'),
                resetEmail: document.getElementById('reset-email'),
                resetOtp: document.getElementById('reset-otp'),
                resetPass: document.getElementById('reset-pass'),
                statusBox: document.getElementById('status'),
                formTitle: document.getElementById('form-title'),
                divSelect: document.getElementById('division-select'),
                citySelect: document.getElementById('city-select')
            };

            // init year
            document.getElementById('year').textContent = new Date().getFullYear();

            // state for forgot password flow
            let isResetStepTwo = false;

            // helper functions
            function showForm(which) {
                els.loginForm.classList.add('hidden');
                els.signupForm.classList.add('hidden');
                els.forgotForm.classList.add('hidden');
                els.statusBox.textContent = '';

                if (which === 'login') {
                    els.formTitle.textContent = 'Seller Login';
                    els.loginForm.classList.remove('hidden');
                } else if (which === 'signup') {
                    els.formTitle.textContent = 'Create Seller Account';
                    els.signupForm.classList.remove('hidden');
                } else if (which === 'forgot') {
                    els.formTitle.textContent = 'Reset Seller Password';
                    els.forgotForm.classList.remove('hidden');
                    resetForgotFlow(); 
                }
            }

            function resetForgotFlow() {
                isResetStepTwo = false;
                els.step1.classList.remove('step-hidden');
                els.step2.classList.add('step-hidden');
                els.forgotBtn.textContent = "Send OTP";
                els.resetOtp.removeAttribute('required');
                els.resetPass.removeAttribute('required');
                els.resetEmail.readOnly = false;
            }

            function postJSON(url, data) {
                return fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                }).then(r => r.json());
            }

            function setStatus(msg, color = '') {
                els.statusBox.textContent = msg;
                els.statusBox.style.color = color;
            }

            // event listeners
            // navigation
            document.getElementById('switch-to-signup').addEventListener('click', e => {
                e.preventDefault();
                showForm('signup');
            });
            document.getElementById('switch-to-login').addEventListener('click', e => {
                e.preventDefault();
                showForm('login');
            });
            document.getElementById('show-forgot').addEventListener('click', e => {
                e.preventDefault();
                showForm('forgot');
            });
            document.getElementById('back-to-login').addEventListener('click', e => {
                e.preventDefault();
                showForm('login');
            });

            // division/city logic
            if (els.divSelect) {
                els.divSelect.addEventListener('change', function() {
                    const selectedDivision = this.value;
                    els.citySelect.innerHTML = '<option value="" disabled selected>Select City</option>';
                    if (selectedDivision && bdLocations[selectedDivision]) {
                        const cities = bdLocations[selectedDivision].sort();
                        cities.forEach(city => {
                            const option = document.createElement('option');
                            option.value = city;
                            option.textContent = city;
                            els.citySelect.appendChild(option);
                        });
                        els.citySelect.disabled = false;
                    } else {
                        els.citySelect.disabled = true;
                    }
                });
            }

            // submit handlers
            // login
            els.loginForm.addEventListener('submit', e => {
                e.preventDefault();
                setStatus('Logging in...', 'white');
                const data = Object.fromEntries(new FormData(els.loginForm).entries());

                postJSON('seller_login.php', data)
                    .then(res => {
                        if (res.success) {
                            sessionStorage.setItem('seller_id', res.seller_id);
                            sessionStorage.setItem('seller_fullname', res.fullname);
                            sessionStorage.setItem('shop_name', res.shop_name);
                            sessionStorage.setItem('seller_loggedIn', 'true');
                            setStatus('Login successful — redirecting...', 'lightgreen');
                            setTimeout(() => window.location.href = 'seller_dashboard.php', 1000);
                        } else {
                            setStatus(res.error || 'Login failed', 'red');
                        }
                    }).catch(() => setStatus('Server error', 'red'));
            });

            // signup
            els.signupForm.addEventListener('submit', e => {
                e.preventDefault();
                setStatus('Creating seller account...', 'white');
                const data = Object.fromEntries(new FormData(els.signupForm).entries());

                postJSON('seller_register.php', data)
                    .then(res => {
                        if (res.success) {
                            setStatus('Account created — please login', 'lightgreen');
                            showForm('login');
                        } else {
                            setStatus(res.error || 'Signup failed', 'red');
                        }
                    }).catch(() => setStatus('Server error', 'red'));
            });

            // forgot password 
            els.forgotForm.addEventListener('submit', e => {
                e.preventDefault();

                if (!isResetStepTwo) {
                    // send otp
                    setStatus('Sending OTP...', 'lightblue');
                    const email = els.resetEmail.value;

                    postJSON('seller_send_otp.php', {
                            email: email
                        })
                        .then(res => {
                            if (res.success) {
                                setStatus('OTP Sent! Check your email.', 'lightgreen');
                                isResetStepTwo = true;
                                els.step1.classList.add('step-hidden');
                                els.step2.classList.remove('step-hidden');
                                els.resetEmail.readOnly = true;
                                els.resetOtp.required = true;
                                els.resetPass.required = true;
                                els.forgotBtn.textContent = "Update Password";
                            } else {
                                setStatus(res.error || 'Failed to send OTP', 'red');
                            }
                        }).catch(() => setStatus('Server error', 'red'));

                } else {
                    // update password
                    setStatus('Updating password...', 'lightblue');
                    const email = els.resetEmail.value;
                    const otp = els.resetOtp.value;
                    const pass = els.resetPass.value;

                    postJSON('seller_reset_password_action.php', {
                            email: email,
                            otp: otp,
                            new_password: pass
                        })
                        .then(res => {
                            if (res.success) {
                                setStatus('Password updated! Redirecting...', 'lightgreen');
                                setTimeout(() => showForm('login'), 2000);
                            } else {
                                setStatus(res.error || 'Update failed', 'red');
                            }
                        }).catch(() => setStatus('Server error', 'red'));
                }
            });

            showForm('login');
        });
    </script>
</body>

</html>