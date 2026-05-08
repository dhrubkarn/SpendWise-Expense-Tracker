// ===== AUTH STATE CHECK =====

// Run when page loads
document.addEventListener("DOMContentLoaded", () => {
    // Load user profile data if logged in
    if (isLoggedIn()) {
        loadUserProfile();
    }
    updateNavbar();
    protectPage();
});

// Load user profile data (including profile picture)
async function loadUserProfile() {
    const userId = getUserId();
    if (!userId) return;
    
    try {
        const response = await fetch('profile.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId, action: 'get' })
        });
        const result = await response.json();
        
        if (result.success && result.user) {
            // Save profile picture to localStorage
            if (result.user.profile_pic) {
                localStorage.setItem('profilePic', result.user.profile_pic);
            } else {
                localStorage.removeItem('profilePic');
            }
            // Update name if changed
            if (result.user.name !== getUserName()) {
                localStorage.setItem('userName', result.user.name);
            }
            // Update navbar
            updateNavbar();
        }
    } catch (err) {
        console.error('Error loading profile:', err);
    }
}

// Check login state
function isLoggedIn() {
    return localStorage.getItem("userLoggedIn") === "true";
}

// Get current user ID (returns null if not logged in)
function getUserId() {
    return localStorage.getItem("userId");
}

// Get current user name (returns null if not logged in)
function getUserName() {
    return localStorage.getItem("userName");
}

// Get profile picture from localStorage
function getProfilePic() {
    return localStorage.getItem("profilePic");
}

// Get first name only (removes last name if present)
function getFirstName() {
    const fullName = getUserName();
    if (!fullName) return "User";
    return fullName.split(' ')[0];
}

// ===== PROTECT PAGES =====
function protectPage() {
    const currentPage = window.location.pathname;

    if (currentPage.includes("dashboard.html") && !isLoggedIn()) {
        alert("Please login first!");
        window.location.replace("login.html");
    }

    if ((currentPage.includes("login.html") || currentPage.includes("signup.html")) && isLoggedIn()) {
        window.location.replace("dashboard.html");
    }
}

// ===== UPDATE NAVBAR =====
function updateNavbar() {
    const nav = document.querySelector(".navbar nav");
    if (!nav) return;

    if (isLoggedIn()) {
        const firstName = getFirstName();
        const profilePic = getProfilePic();
        
        let profileHtml = '';
        if (profilePic && profilePic !== 'null' && profilePic !== '') {
            profileHtml = `<img src="${profilePic}" class="profile-nav-icon" alt="Profile" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover;">`;
        } else {
            profileHtml = `<span class="profile-nav-icon default-icon" style="font-size: 20px; display: flex; align-items: center; justify-content: center; background: #0f766e; color: white; width: 32px; height: 32px; border-radius: 50%;">👤</span>`;
        }
        
        nav.innerHTML = `
            <a href="index.html">Home</a>
            <a href="dashboard.html">Dashboard</a>
            <a href="profile.html" class="profile-link" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none; color: #0f766e; font-weight: 500; padding: 4px 12px; border-radius: 30px; background: rgba(15, 118, 110, 0.1);">
                ${profileHtml}
                <span style="font-size: 14px; font-weight: 600;">${firstName}</span>
            </a>
            <a href="#" id="logoutBtn" class="btn-nav" style="background: #0f766e; color: white; padding: 8px 16px; border-radius: 8px; text-decoration: none;">Logout</a>
        `;

        const logoutBtn = document.getElementById("logoutBtn");
        if (logoutBtn) logoutBtn.addEventListener("click", logoutUser);
    } else {
        nav.innerHTML = `
            <a href="index.html">Home</a>
            <a href="login.html">Login</a>
            <a href="signup.html" class="btn-nav" style="background: #0f766e; color: white; padding: 8px 16px; border-radius: 8px; text-decoration: none;">Sign Up</a>
        `;
    }
}

// ===== LOGIN FUNCTION =====
function loginUser(userId, userName) {
    localStorage.setItem("userLoggedIn", "true");
    localStorage.setItem("userId", userId);
    localStorage.setItem("userName", userName);
    window.location.replace("dashboard.html");
}

// ===== LOGOUT FUNCTION =====
function logoutUser() {
    localStorage.removeItem("userLoggedIn");
    localStorage.removeItem("userId");
    localStorage.removeItem("userName");
    localStorage.removeItem("profilePic");
    window.location.replace("login.html");
}

// ===== HELPER FOR AUTHENTICATED REQUESTS =====
function getAuthHeaders() {
    return {
        'Content-Type': 'application/json',
        'X-User-Id': getUserId()
    };
}