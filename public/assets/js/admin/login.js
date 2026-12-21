document.addEventListener('DOMContentLoaded', function() {
    // Toggle password visibility
  const passwordInput = document.getElementById('passwordInput');
  const togglePassword = document.getElementById('togglePassword');

  if (passwordInput && togglePassword) {
    togglePassword.addEventListener('click', function() {
      const isPasswordHidden = passwordInput.type === 'password';

      passwordInput.type = isPasswordHidden ? 'text' : 'password';

      const icon = this.querySelector('i');

      if (icon) {
        icon.classList.toggle('fa-eye', !isPasswordHidden);
        icon.classList.toggle('fa-eye-slash', isPasswordHidden);
      }

      const labels = {
        ar: isPasswordHidden ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور',
        en: isPasswordHidden ? 'Hide password' : 'Show password',
        de: isPasswordHidden ? 'Passwort verbergen' : 'Passwort anzeigen'
      };

      const lang = document.documentElement.lang;

      this.setAttribute('aria-label', labels[lang] || labels.en);
      this.setAttribute('aria-pressed', String(isPasswordHidden));
    });
  }
  const loginForm = document.getElementById('loginForm');
  
  if (!loginForm) return;
  
  const UI_TEXT = {
    verifying: loginForm.dataset.verifying,
    submitBtn: loginForm.dataset.submitBtn,
    networkError: loginForm.dataset.networkError
  };
  
  let isSubmitting = false;
  
  loginForm.addEventListener('submit', async function(e) {
    e.preventDefault();
    
    if (isSubmitting) return;
    
    isSubmitting = true;
    
    const btn = document.getElementById('submitBtn');
    const alertBox = document.getElementById('login-alert');
    
    if (!btn || !alertBox) {
      isSubmitting = false;
      return;
    }
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mx-2"></i> ' + UI_TEXT.verifying;
    alertBox.classList.add('d-none');
    
    const formData = new FormData(this);
    const csrfToken = document.getElementById('csrfTokenInput')?.value || '';
    
    try {
      const response = await fetch('/admin/login/process', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': csrfToken,
          'Accept': 'application/json'
        },
        body: formData
      });
      
      const rawText = await response.text();
      let result;
      
      try {
        result = JSON.parse(rawText);
      } catch (parseErr) {
        console.error('Server raw response:', rawText);
        throw new Error('Invalid JSON response from server');
      }
      
      alertBox.classList.remove('d-none');
      
      if (result.success) {
        alertBox.className = 'alert alert-success p-2 small text-center mb-3';
        alertBox.textContent = result.message;
        
        window.location.assign(result.redirect || '/admin/verify-2fa');
        return;
      }
      
      alertBox.className = 'alert alert-danger p-2 small text-center mb-3';
      alertBox.textContent = result.message;
      
      isSubmitting = false;
      btn.disabled = false;
      btn.textContent = UI_TEXT.submitBtn;
      
      if (result.new_captcha) {
        const capEl = document.getElementById('captchaQuestion');
        const capInput = document.getElementById('captchaInput');
        
        if (capEl) capEl.textContent = result.new_captcha;
        if (capInput) capInput.value = '';
      }
      
      if (response.status === 403) {
        setTimeout(() => window.location.reload(), 1000);
      }
      
    } catch (error) {
      console.error('Login request error:', error);
      
      alertBox.classList.remove('d-none');
      alertBox.className = 'alert alert-danger p-2 small text-center mb-3';
      alertBox.textContent = UI_TEXT.networkError;
      
      isSubmitting = false;
      btn.disabled = false;
      btn.textContent = UI_TEXT.submitBtn;
    }
  });
});