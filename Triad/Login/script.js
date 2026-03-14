/**
 * Login/script.js — Unified login (no role selection)
 * The server determines the role from the database and redirects accordingly.
 * Staff → staff.html | Manager/Owner → owner.html
 */
document.addEventListener("DOMContentLoaded", () => {
    const overlay        = document.getElementById("overlay");
    const loginBox       = document.getElementById("loginBox");
    const loginBtn       = document.getElementById("loginBtn");
    const togglePassword = document.getElementById("togglePassword");
    const passwordInput  = document.getElementById("password");
    const emailInput     = document.getElementById("emailInput");
    const signInBtn      = document.getElementById("signInBtn");
    const eyeBtn         = document.getElementById("eyeBtn");

    /* ── Toast ── */
    function showNotification(msg, color = "#e53e3e") {
        let toast = document.getElementById("loginToast");
        if (!toast) {
            toast = document.createElement("div");
            toast.id = "loginToast";
            Object.assign(toast.style, {
                position: "fixed", top: "20px", left: "50%",
                transform: "translateX(-50%)", color: "#fff",
                padding: "10px 20px", borderRadius: "8px",
                boxShadow: "0 4px 12px rgba(0,0,0,0.2)", zIndex: "10000",
                fontSize: "14px", fontWeight: "600", opacity: "0",
                transition: "opacity 0.3s", pointerEvents: "none"
            });
            document.body.appendChild(toast);
        }
        toast.style.backgroundColor = color;
        toast.textContent = msg;
        requestAnimationFrame(() => { toast.style.opacity = "1"; });
        clearTimeout(toast._timer);
        toast._timer = setTimeout(() => { toast.style.opacity = "0"; }, 3000);
    }

    function setLoading(on) {
        signInBtn.disabled    = on;
        signInBtn.textContent = on ? "Signing in…" : "Sign In";
        signInBtn.style.opacity = on ? "0.7" : "1";
    }

    /* ── Open login overlay directly (no role step) ── */
    loginBtn.addEventListener("click", () => {
        overlay.style.display = "flex";
        emailInput.focus();
    });

    /* ── Show/hide password ── */
    togglePassword.addEventListener("change", () => {
        passwordInput.type = togglePassword.checked ? "text" : "password";
    });
    eyeBtn.addEventListener("click", () => {
        const nowText = passwordInput.type === "password";
        passwordInput.type = nowText ? "text" : "password";
        togglePassword.checked = nowText;
    });

    emailInput.addEventListener("input",    () => { emailInput.style.borderColor    = ""; });
    passwordInput.addEventListener("input", () => { passwordInput.style.borderColor = ""; });

    /* ── Unified Sign In ── */
    signInBtn.addEventListener("click", async () => {
        const emailValue    = emailInput.value.trim();
        const passwordValue = passwordInput.value.trim();

        emailInput.style.borderColor    = "";
        passwordInput.style.borderColor = "";

        if (!emailValue)    emailInput.style.borderColor    = "red";
        if (!passwordValue) passwordInput.style.borderColor = "red";
        if (!emailValue || !passwordValue) {
            showNotification("Please enter your credentials.");
            return;
        }

        setLoading(true);
        try {
            const res = await fetch("../api/auth.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    action:   "unified_login",
                    email:    emailValue,
                    password: passwordValue
                })
            });
            const data = await res.json();

            if (data.success) {
                if (data.role === "owner" || data.role === "manager") {
                    sessionStorage.setItem("triad_role",     "owner");
                    sessionStorage.setItem("triad_username", data.username || emailValue);
                    window.location.href = "../owner/owner.html";
                } else {
                    sessionStorage.setItem("triad_role",        "staff");
                    sessionStorage.setItem("triad_staff_id",    data.staff_id  || "");
                    sessionStorage.setItem("triad_staff_name",  data.name      || "Staff");
                    sessionStorage.setItem("triad_staff_email", data.email     || emailValue);
                    sessionStorage.setItem("triad_staff_role",  data.position  || "Cashier");
                    window.location.href = "../Staff/staff.html";
                }
            } else {
                showNotification(data.message || "Invalid credentials.");
                passwordInput.style.borderColor = "red";
                setLoading(false);
            }
        } catch (err) {
            setLoading(false);
            showNotification("Cannot reach server. Is XAMPP running?");
            console.error("Login error:", err);
        }
    });

    /* ── Enter key submits ── */
    [emailInput, passwordInput].forEach(el => {
        el.addEventListener("keydown", e => { if (e.key === "Enter") signInBtn.click(); });
    });

    /* ── Click outside closes overlay ── */
    overlay.addEventListener("click", e => {
        if (e.target === overlay) overlay.style.display = "none";
    });
});
