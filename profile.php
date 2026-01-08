<?php
session_start();
include 'db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: userlogin.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile</title>
    <link rel="icon" type="image/png" href="img/only-logo.png">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --bg-body: #f3f4f6;
            --bg-card: #ffffff;
            --text-main: #1f2937;
            --text-muted: #6b7280;
            --border: #e5e7eb;
            --shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding-top: 60px;
            padding-bottom: 40px;
        }

        .container {
            width: 100%;
            max-width: 800px;
            padding: 0 20px;
        }

        .profile-card {
            background: var(--bg-card);
            border-radius: 16px;
            box-shadow: var(--shadow);
            padding: 40px;
            position: relative;
            overflow: hidden;
            transition: height 0.3s ease;
        }

        .top-nav {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
        }

        .btn-home {
            text-decoration: none;
            color: var(--text-muted);
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: color 0.2s;
            background: transparent;
            border: none;
            cursor: pointer;
        }

        .btn-home:hover {
            color: var(--primary);
        }

        .btn-edit {
            background: transparent;
            border: 1px solid var(--border);
            color: var(--text-main);
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-edit:hover {
            border-color: var(--primary);
            color: var(--primary);
            background: rgba(79, 70, 229, 0.05);
        }

        .profile-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .img-wrapper {
            position: relative;
            width: 120px;
            height: 120px;
            margin: 0 auto 15px;
        }

        .profile-photo {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .user-name {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .user-email {
            color: var(--text-muted);
            font-size: 15px;
        }

        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 30px;
            border-top: 1px solid var(--border);
            padding-top: 30px;
        }

        .detail-item strong {
            display: block;
            font-size: 12px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .detail-item span {
            font-size: 16px;
            font-weight: 500;
        }

        #editForm {
            display: none;
            animation: fadeIn 0.3s ease;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 5px;
        }

        .full-width {
            grid-column: span 2;
        }

        .section-title {
            grid-column: span 2;
            font-size: 18px;
            font-weight: 600;
            margin-top: 20px;
            margin-bottom: 10px;
            color: var(--text-main);
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border);
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-main);
            margin-bottom: 6px;
        }

        input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
            transition: all 0.2s;
            background: #f9fafb;
        }

        input:focus {
            outline: none;
            border-color: var(--primary);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        input[readonly] {
            background: #e5e7eb;
            color: #6b7280;
            cursor: not-allowed;
        }

        .file-upload-wrapper {
            text-align: center;
            margin-bottom: 20px;
        }

        input[type="file"] {
            border: 1px dashed var(--border);
            background: white;
            cursor: pointer;
            width: auto;
            display: inline-block;
        }

        .btn-save {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 20px;
            width: 100%;
        }

        .btn-save:hover {
            background: var(--primary-hover);
        }

        .btn-save:disabled {
            opacity: 0.7;
            cursor: wait;
        }

        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: center;
            gap: 12px;
            transform: translateX(120%);
            transition: transform 0.3s cubic-bezier(0.68, -0.55, 0.27, 1.55);
            z-index: 10000;
            border-left: 4px solid var(--primary);
            font-size: 14px;
        }

        .toast.show {
            transform: translateX(0);
        }

        .toast.success {
            border-color: #10b981;
        }

        .toast.error {
            border-color: #ef4444;
        }

        .toast i {
            font-size: 18px;
        }

        @media (max-width: 600px) {

            .details-grid,
            .form-grid {
                grid-template-columns: 1fr;
            }

            .full-width {
                grid-column: span 1;
            }

            .profile-card {
                padding: 25px;
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="profile-card">
            <div class="top-nav">
                <button class="btn-home" onclick="window.location.href='index.php'">
                    <i class="fa-solid fa-arrow-left"></i> Back Home
                </button>
                <button class="btn-edit" id="editToggle">
                    <i class="fa-solid fa-pen"></i> Edit Profile
                </button>
            </div>

            <div id="viewProfile">
                <div class="profile-header">
                    <div class="img-wrapper">
                        <img src="<?php echo $user['profile_image'] ? 'uploads/' . $user['profile_image'] : 'img/default_user.png'; ?>" alt="Profile" class="profile-photo">
                    </div>
                    <h1 class="user-name"><?php echo htmlspecialchars($user['fullname']); ?></h1>
                    <p class="user-email"><?php echo htmlspecialchars($user['email']); ?></p>
                </div>

                <div class="details-grid">
                    <div class="detail-item"><strong>Address</strong><span><?php echo htmlspecialchars($user['address']); ?></span></div>
                    <div class="detail-item"><strong>City</strong><span><?php echo htmlspecialchars($user['city']); ?></span></div>
                    <div class="detail-item"><strong>Division</strong><span><?php echo htmlspecialchars($user['division']); ?></span></div>
                    <div class="detail-item"><strong>Contact</strong><span><?php echo htmlspecialchars($user['contact']); ?></span></div>
                    <div class="detail-item full-width"><strong>Member Since</strong><span><?php echo date("F d, Y", strtotime($user['created_at'])); ?></span></div>
                </div>
            </div>

            <form id="editForm" enctype="multipart/form-data">
                <div class="profile-header">
                    <div class="img-wrapper">
                        <img id="profilePreview" src="<?php echo $user['profile_image'] ? 'uploads/' . $user['profile_image'] : 'img/default_user.png'; ?>" alt="Preview" class="profile-photo">
                    </div>
                    <div class="file-upload-wrapper">
                        <input type="file" name="profile_image" id="profile_image" accept="image/*">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <input type="text" name="address" value="<?php echo htmlspecialchars($user['address']); ?>">
                    </div>
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" name="city" value="<?php echo htmlspecialchars($user['city']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Division</label>
                        <input type="text" name="division" value="<?php echo htmlspecialchars($user['division']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Contact Number</label>
                        <input type="text" name="contact" value="<?php echo htmlspecialchars($user['contact']); ?>">
                    </div>

                    <div class="section-title">Change Password</div>

                    <div class="form-group full-width">
                        <label>Current Password (Required for changes)</label>
                        <input type="password" name="current_password">
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password">
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password">
                    </div>

                    <div class="form-group full-width">
                        <button type="submit" class="btn-save" id="saveBtn">Save Changes</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="toast" class="toast">
        <i id="toastIcon" class="fa-solid"></i>
        <span id="toastMsg">Notification</span>
    </div>

    <script>
        const editBtn = document.getElementById("editToggle");
        const viewProfile = document.getElementById("viewProfile");
        const editForm = document.getElementById("editForm");
        const profileInput = document.getElementById("profile_image");
        const profilePreview = document.getElementById("profilePreview");
        const saveBtn = document.getElementById("saveBtn");

        // toggle edit mode
        editBtn.addEventListener("click", () => {
            const isHidden = editForm.style.display === "none" || editForm.style.display === "";

            if (isHidden) {
                editForm.style.display = "block";
                viewProfile.style.display = "none";
                editBtn.innerHTML = '<i class="fa-solid fa-xmark"></i> Cancel';
            } else {
                editForm.style.display = "none";
                viewProfile.style.display = "block";
                editBtn.innerHTML = '<i class="fa-solid fa-pen"></i> Edit Profile';
            }
        });

        // image preview
        profileInput.addEventListener("change", function() {
            const file = this.files[0];
            if (file) {
                profilePreview.src = URL.createObjectURL(file);
            }
        });

        // ajax form submit 
        editForm.addEventListener('submit', function(e) {
            e.preventDefault();

            // ui feedback: loading
            const originalText = saveBtn.innerText;
            saveBtn.innerText = "Saving...";
            saveBtn.disabled = true;

            const formData = new FormData(this);

            fetch('update_profile.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text())
                .then(data => {
                    const res = data.trim();

                    if (res === 'success') {
                        showToast('Profile updated successfully!', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else if (res === 'pw_success') {
                        showToast('Password updated successfully!', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else if (res === 'pw_mismatch') {
                        showToast('New passwords do not match!', 'error');
                    } else if (res === 'pw_wrong') {
                        showToast('Current password incorrect!', 'error');
                    } else {
                        showToast('Update failed: ' + res, 'error');
                    }
                })
                .catch(error => {
                    showToast('Network error occurred.', 'error');
                    console.error(error);
                })
                .finally(() => {
                    // restore button
                    saveBtn.innerText = originalText;
                    saveBtn.disabled = false;
                });
        });

        // toast logic
        function showToast(msg, type) {
            const toast = document.getElementById('toast');
            const icon = document.getElementById('toastIcon');
            const text = document.getElementById('toastMsg');

            text.textContent = msg;
            toast.className = 'toast show ' + type;

            if (type === 'success') {
                icon.className = 'fa-solid fa-check-circle';
                icon.style.color = '#10b981';
            } else {
                icon.className = 'fa-solid fa-exclamation-circle';
                icon.style.color = '#ef4444';
            }

            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }
    </script>

</body>

</html>