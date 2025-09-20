document.addEventListener('DOMContentLoaded', function() {
  const passwordInput = document.getElementById('password');
  const usernameInput = document.getElementById('username');
  const usernameHelpBlock = document.getElementById('usernameHelpBlock');
  const eyeIcon = document.getElementById('eye-icon');
  const confirmPasswordInput = document.getElementById('confirm_password');
  const btn = document.getElementById('signup');
  const passwordHelpBlock = document.getElementById('passwordHelpBlock');
  const form = document.getElementById('signupForm');

  // Validation state tracking
  let validationState = {
    password: false,
    confirmPassword: false,
    username: false
  };

  // Function to check if all validations pass and enable/disable button
  function updateButtonState() {
    const allValid = validationState.password && validationState.confirmPassword && validationState.username;
    btn.disabled = !allValid;
    
    // Optional: Add visual feedback to button
    if (allValid) {
      btn.classList.remove('btn-secondary');
      btn.classList.add('btn-primary');
    } else {
      btn.classList.remove('btn-primary');
      btn.classList.add('btn-secondary');
    }
  }


  eyeIcon.addEventListener('click', function () {
    const type = passwordInput.type === 'password' ? 'text' : 'password';
    const confirmType = confirmPasswordInput.type === 'password' ? 'text' : 'password';
    passwordInput.type = type;
    confirmPasswordInput.type = confirmType;
    this.classList.toggle('fa-eye');
    this.classList.toggle('fa-eye-slash');
  });

  passwordInput.addEventListener('input', function validatePassword() {
    let password = this.value;
    let helpText = passwordHelpBlock;

    let minLength = password.length >= 8;
    let hasUpper = /[A-Z]/.test(password);
    let hasLower = /[a-z]/.test(password);
    let hasNumber = /[0-9]/.test(password);
    let hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(password);

    if (!minLength || !hasUpper || !hasLower || !hasNumber || !hasSpecial) {
      passwordInput.style.color = 'red';
      helpText.classList.remove('text-success');
      helpText.classList.add('text-danger');

      helpText.innerHTML = `
        Password must have:<br>
        ${minLength ? '✅' : '❌'} At least 8 characters<br>
        ${hasUpper ? '✅' : '❌'} An uppercase letter<br>
        ${hasLower ? '✅' : '❌'} A lowercase letter<br>
        ${hasNumber ? '✅' : '❌'} A number<br>
        ${hasSpecial ? '✅' : '❌'} A special character
      `;
      validationState.password = false;
    } else {
      passwordInput.style.color = 'green';
      helpText.classList.remove('text-danger');
      helpText.classList.add('text-success');
      helpText.textContent = '✅ Password is strong';
      validationState.password = true;
    }

    // Recheck confirm password when main password changes
    passwordMatch();
    updateButtonState();
  });

  function passwordMatch() {
    if (passwordInput.value !== confirmPasswordInput.value || confirmPasswordInput.value === '') {
      confirmPasswordInput.style.color = "red";
      validationState.confirmPassword = false;
    } else {
      confirmPasswordInput.style.color = "green";
      validationState.confirmPassword = true;
    }
    updateButtonState();
  }

  confirmPasswordInput.addEventListener('keyup', passwordMatch);
  confirmPasswordInput.addEventListener('blur', passwordMatch);

  usernameInput.addEventListener('keyup', function CheckUsername() {
    const username = usernameInput.value.trim();

    if (username.length >= 3) {
      fetch('check_username.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'username=' + encodeURIComponent(username)
      })
      .then(response => response.json())
      .then(data => {
        if (data === 'taken') {
         
          usernameHelpBlock.textContent = 'Username already exists.';
          usernameHelpBlock.classList.remove('text-success');
          usernameHelpBlock.classList.add('text-danger');
          validationState.username = false;
        } else if (data === 'available') {
          
          usernameHelpBlock.textContent = 'Username is available.';
          usernameHelpBlock.classList.remove('text-danger');
          usernameHelpBlock.classList.add('text-success');
          validationState.username = true;
        } else {
          usernameHelpBlock.textContent = 'Error checking username.';
          usernameHelpBlock.classList.add('text-danger');
          validationState.username = false;
        }
        updateButtonState();
      })
      .catch(error => {
        console.error('Error:', error);
        usernameHelpBlock.textContent = 'Error checking username.';
        usernameHelpBlock.classList.add('text-danger');
        validationState.username = false;
        updateButtonState();
      });
    } else {
      usernameHelpBlock.textContent = '';
      validationState.username = false;
      updateButtonState();
    }
  });

  // Optional: Prevent form submission if validations fail
  form.addEventListener('submit', function(e) {
    const allValid = validationState.password && validationState.confirmPassword && validationState.username;
    if (!allValid) {
      e.preventDefault();
      alert('Please complete all required fields correctly before submitting.');
      return false;
    }
  });

});