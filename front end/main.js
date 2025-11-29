let isLoggedIn = false;
let userName = '';

function logout() {
    if (confirm('Are you sure you want to logout?')) {
        isLoggedIn = false;
        userName = '';
        
        // Show login button, hide logout button
        document.getElementById('loginNavItem').style.display = 'block';
        document.getElementById('logoutNavItem').style.display = 'none';
        
        // Reset login button text
        document.getElementById('loginBtn').innerHTML = '<i class="fas fa-user"></i> Login';
        
        // Go to home page
        window.location.href = 'index.html';
        
        alert('You have been logged out successfully!');
    }
}

function openLoginModal() {
    const loginModalEl = document.getElementById('loginModal');
    const registerModalEl = document.getElementById('registerModal');
    
    if (registerModalEl) {
        const registerModal = bootstrap.Modal.getInstance(registerModalEl);
        if (registerModal) registerModal.hide();
    }
    
    const loginModal = new bootstrap.Modal(loginModalEl);
    loginModal.show();
}

function openRegisterModal() {
    const loginModalEl = document.getElementById('loginModal');
    const registerModalEl = document.getElementById('registerModal');
    
    if (loginModalEl) {
        const loginModal = bootstrap.Modal.getInstance(loginModalEl);
        if (loginModal) loginModal.hide();
    }
    
    const registerModal = new bootstrap.Modal(registerModalEl);
    registerModal.show();
}

const trackingData = {
    'EC123456789': {
        senderName: 'John Anderson',
        receiverName: 'Sarah Williams',
        origin: 'New York, NY',
        destination: 'Los Angeles, CA',
        packageType: 'Express Document',
        status: 'In Progress',
        timeline: [
            { date: '2024-11-01 09:30 AM', status: 'Package Received', location: 'New York Distribution Center', completed: true },
            { date: '2024-11-02 02:15 PM', status: 'In Transit', location: 'Chicago Hub', completed: true },
            { date: '2024-11-04 11:45 AM', status: 'Arrived at Destination', location: 'Los Angeles Center', completed: true },
            { date: '2024-11-06 08:20 AM', status: 'Out for Delivery', location: 'Los Angeles', completed: false }
        ]
    }
};

function displayTrackingInfo(trackingNumber, data) {
    document.getElementById('displayTrackingNumber').textContent = trackingNumber;
    document.getElementById('senderName').textContent = data.senderName;
    document.getElementById('receiverName').textContent = data.receiverName;
    document.getElementById('originCity').textContent = data.origin;
    document.getElementById('destinationCity').textContent = data.destination;
    document.getElementById('packageType').textContent = data.packageType;

    const statusBadge = document.getElementById('currentStatus');
    statusBadge.textContent = data.status;
    statusBadge.className = 'status-badge ' + (data.status === 'Delivered' ? 'badge-delivered' : 'badge-in-progress');

    const timeline = document.getElementById('timeline');
    timeline.innerHTML = '';
    data.timeline.forEach(item => {
        timeline.innerHTML += `
            <div class="timeline-item">
                <div class="timeline-dot ${item.completed ? 'completed' : ''}"></div>
                <div class="timeline-content">
                    <div class="timeline-date">${item.date}</div>
                    <div style="color: var(--text-dark); font-weight: 600; margin-bottom: 0.3rem;">${item.status}</div>
                    <div style="color: var(--text-gray);"><i class="fas fa-map-marker-alt"></i> ${item.location}</div>
                </div>
            </div>
        `;
    });

    document.getElementById('statusContainer').style.display = 'block';
    document.getElementById('statusContainer').scrollIntoView({ behavior: 'smooth' });
}

// Initialize login state on page load
document.addEventListener('DOMContentLoaded', function() {
    // Check if user is logged in (you might want to use localStorage for persistence)
    const loginBtn = document.getElementById('loginBtn');
    const logoutBtn = document.getElementById('logoutBtn');
    const loginNavItem = document.getElementById('loginNavItem');
    const logoutNavItem = document.getElementById('logoutNavItem');
    
    if (isLoggedIn && loginBtn && logoutBtn && loginNavItem && logoutNavItem) {
        loginNavItem.style.display = 'none';
        logoutNavItem.style.display = 'block';
        logoutBtn.innerHTML = `<i class="fas fa-user-check"></i> ${userName} | Logout`;
    }
    
    // Add event listeners for login form if it exists
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const email = document.getElementById('loginEmail').value;
            const password = document.getElementById('loginPassword').value;
            
            if (email && password) {
                isLoggedIn = true;
                userName = email.split('@')[0];
                
                // Hide login button, show logout button
                document.getElementById('loginNavItem').style.display = 'none';
                document.getElementById('logoutNavItem').style.display = 'block';
                document.getElementById('logoutBtn').innerHTML = `<i class="fas fa-user-check"></i> ${userName} | Logout`;
                
                bootstrap.Modal.getInstance(document.getElementById('loginModal')).hide();
                alert('Login successful! Welcome ' + userName);
            }
        });
    }
    
    // Add event listeners for register form if it exists
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const name = document.getElementById('registerName').value;
            const email = document.getElementById('registerEmail').value;
            const password = document.getElementById('registerPassword').value;
            const confirmPassword = document.getElementById('registerConfirmPassword').value;
            
            if (password !== confirmPassword) {
                alert('Passwords do not match!');
                return;
            }
            
            if (name && email && password) {
                isLoggedIn = true;
                userName = name;
                
                // Hide login button, show logout button
                document.getElementById('loginNavItem').style.display = 'none';
                document.getElementById('logoutNavItem').style.display = 'block';
                document.getElementById('logoutBtn').innerHTML = `<i class="fas fa-user-check"></i> ${userName} | Logout`;
                
                bootstrap.Modal.getInstance(document.getElementById('registerModal')).hide();
                alert('Registration successful! Welcome ' + userName);
            }
        });
    }
    
    // Add event listeners for tracking form if it exists
    const trackingForm = document.getElementById('trackingForm');
    if (trackingForm) {
        trackingForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const trackingNumber = document.getElementById('trackingNumber').value.trim();
            
            if (trackingData[trackingNumber]) {
                displayTrackingInfo(trackingNumber, trackingData[trackingNumber]);
            } else {
                alert('Tracking number not found. Try: EC123456789');
            }
        });
    }
    
    // Add event listeners for contact form if it exists
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();
            alert('Thank you! We will respond within 24 hours.');
            this.reset();
        });
    }
    
    // Add event listeners for pricing buttons
    const pricingButtons = document.querySelectorAll('.pricing-card .btn-luxury');
    pricingButtons.forEach(button => {
        button.addEventListener('click', function() {
            const planName = this.closest('.pricing-card').querySelector('.pricing-name').textContent;
            alert(`Thank you for selecting the ${planName} plan! Our team will contact you shortly.`);
        });
    });
});