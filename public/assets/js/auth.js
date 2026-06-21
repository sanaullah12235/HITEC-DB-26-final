/**
 * auth.js - Premium Auth Handler for HiSUP
 */
const loginForm = document.getElementById('loginForm');

if (loginForm) {
    loginForm.addEventListener('submit', async (e) => {
        // 1. Prevent native form reload
        e.preventDefault();
        
        const errorDiv = document.getElementById('error-toast');
        const submitBtn = document.getElementById('submitBtn');
        const originalBtnText = submitBtn.innerText;
        
        // Clear previous errors
        errorDiv.style.display = 'none';
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Authenticating...';
        submitBtn.disabled = true;

        // 2. Prepare Form Data
        const formData = new FormData(loginForm);

        try {
            // 3. Send Async POST to index.php
            const response = await fetch('index.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                // 4. Success: Show success state and redirect
                submitBtn.innerHTML = '<i class="fas fa-check"></i> Success!';
                submitBtn.style.background = '#48bb78';
                
                setTimeout(() => {
                    window.location.href = result.redirect;
                }, 800);
            } else {
                // 5. Fail: Show error in toast
                errorDiv.innerText = result.message;
                errorDiv.style.display = 'block';
                submitBtn.innerText = originalBtnText;
                submitBtn.disabled = false;
            }

        } catch (error) {
            console.error('Fetch error:', error);
            errorDiv.innerText = 'Server connection error. Please try again.';
            errorDiv.style.display = 'block';
            submitBtn.innerText = originalBtnText;
            submitBtn.disabled = false;
        }
    });
}
