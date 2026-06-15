// Toast Notification Helper
function showToast(title, message, type = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    
    const toast = document.createElement('div');
    toast.className = `toast-new toast-${type}`;
    
    const icon = type === 'success' ? '✨' : '⚠️';
    
    toast.innerHTML = `
        <div class="toast-icon-new">${icon}</div>
        <div class="toast-content-new">
            <strong>${title}</strong>
            <span>${message}</span>
        </div>
        <button class="toast-close-new">&times;</button>
    `;
    
    container.appendChild(toast);
    
    // Close button handler
    toast.querySelector('.toast-close-new').addEventListener('click', () => {
        toast.style.animation = 'toastFadeOut 0.3s forwards';
        setTimeout(() => toast.remove(), 300);
    });
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (toast.parentNode) {
            toast.style.animation = 'toastFadeOut 0.3s forwards';
            setTimeout(() => toast.remove(), 300);
        }
    }, 5000);
}

// Navbar scroll effect
window.addEventListener('scroll', () => {
    const navbar = document.getElementById('navbar');
    if (window.scrollY > 50) {
        navbar.classList.add('scrolled');
    } else {
        navbar.classList.remove('scrolled');
    }
});

// Smooth scrolling for anchor links and cross-page loads
document.querySelectorAll('a').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        const href = this.getAttribute('href');
        if (!href) return;

        // Extract the target hash and page
        const isHashOnly = href.startsWith('#');
        const hasHash = href.includes('#');
        
        if (isHashOnly || hasHash) {
            let targetHash = isHashOnly ? href : '#' + href.split('#')[1];
            let targetPage = isHashOnly ? '' : href.split('#')[0];
            
            const currentPage = window.location.pathname.split('/').pop() || 'index.php';
            
            // If the link is for the current page
            if (isHashOnly || targetPage === currentPage || (targetPage === 'index.php' && currentPage === '')) {
                const target = document.querySelector(targetHash);
                if (target) {
                    e.preventDefault();
                    history.pushState(null, null, targetHash); // Update URL without jumping
                    
                    const targetPosition = target.getBoundingClientRect().top + window.scrollY;
                    window.scrollTo({
                        top: targetPosition - 80, // Adjust for navbar height
                        behavior: 'smooth'
                    });
                }
            }
        }
    });
});

// Handle smooth scroll on page load if there's a hash (e.g. from kontak.php to index.php#beranda)
window.addEventListener('load', () => {
    if (window.location.hash) {
        const target = document.querySelector(window.location.hash);
        if (target) {
            // Jump to top immediately to override native browser jump
            window.scrollTo(0, 0);
            
            // Wait a tiny bit and then smooth scroll
            setTimeout(() => {
                const targetPosition = target.getBoundingClientRect().top + window.scrollY;
                window.scrollTo({
                    top: targetPosition - 80,
                    behavior: 'smooth'
                });
            }, 150);
        }
    }
});

// --- MODAL CONTROLLERS (Login, Register, Forgot Password) ---
const loginBtn = document.getElementById('loginBtn');
const loginModal = document.getElementById('loginModal');
const closeModalBtn = document.getElementById('closeModalBtn');

const registerModal = document.getElementById('registerModal');
const openRegisterBtn = document.getElementById('openRegisterBtn');
const closeRegisterModalBtn = document.getElementById('closeRegisterModalBtn');
const backToLoginFromReg = document.getElementById('backToLoginFromReg');

const forgotModal = document.getElementById('forgotModal');
const openForgotBtn = document.getElementById('openForgotBtn');
const closeForgotModalBtn = document.getElementById('closeForgotModalBtn');
const backToLoginFromForgot = document.getElementById('backToLoginFromForgot');

const bookingModal = document.getElementById('bookingModal');

// Utility to close all modals
function closeAllModals() {
    [loginModal, registerModal, forgotModal, bookingModal].forEach(modal => {
        if (modal) modal.classList.remove('show');
    });
}

// Login triggers
if (loginBtn && loginModal) {
    loginBtn.addEventListener('click', (e) => {
        e.preventDefault();
        closeAllModals();
        loginModal.classList.add('show');
    });
}
if (closeModalBtn) {
    closeModalBtn.addEventListener('click', closeAllModals);
}

// Register triggers
if (openRegisterBtn && registerModal) {
    openRegisterBtn.addEventListener('click', (e) => {
        e.preventDefault();
        closeAllModals();
        registerModal.classList.add('show');
    });
}
if (closeRegisterModalBtn) {
    closeRegisterModalBtn.addEventListener('click', closeAllModals);
}
if (backToLoginFromReg && loginModal) {
    backToLoginFromReg.addEventListener('click', (e) => {
        e.preventDefault();
        closeAllModals();
        loginModal.classList.add('show');
    });
}

// Forgot Password triggers
if (openForgotBtn && forgotModal) {
    openForgotBtn.addEventListener('click', (e) => {
        e.preventDefault();
        closeAllModals();
        forgotModal.classList.add('show');
    });
}
if (closeForgotModalBtn) {
    closeForgotModalBtn.addEventListener('click', closeAllModals);
}
if (backToLoginFromForgot && loginModal) {
    backToLoginFromForgot.addEventListener('click', (e) => {
        e.preventDefault();
        closeAllModals();
        loginModal.classList.add('show');
    });
}

// Close if clicked outside
window.addEventListener('click', (e) => {
    if (e.target === loginModal || e.target === registerModal || e.target === forgotModal) {
        closeAllModals();
    }
});


// --- DYNAMIC LIVE CHAT WIDGET SYSTEM ---
const chatToggleBtn = document.getElementById('chatToggleBtn');
const chatWindow = document.getElementById('chatWindow');
const closeChatBtn = document.getElementById('closeChatBtn');
const chatInitForm = document.getElementById('chatInitForm');
const chatGuestName = document.getElementById('chatGuestName');
const chatBody = document.getElementById('chatBody');
const chatFooter = document.getElementById('chatFooter');
const chatSendForm = document.getElementById('chatSendForm');
const chatInput = document.getElementById('chatInput');

let adminId = null;
let chatInterval = null;
let lastMessageCount = 0;

// Fetch admin ID
async function fetchAdminId() {
    try {
        const res = await fetch('api_chat.php?action=get_admin_id');
        const data = await res.json();
        if (data.status === 'success') {
            adminId = data.admin_id;
        }
    } catch (err) {
        console.error('Failed to get Admin ID:', err);
    }
}

// Toggle Chat Window
if (chatToggleBtn && chatWindow) {
    chatToggleBtn.addEventListener('click', () => {
        const isShown = chatWindow.classList.contains('show');
        if (isShown) {
            chatWindow.classList.remove('show');
            clearInterval(chatInterval);
        } else {
            chatWindow.classList.add('show');
            // Scroll to bottom
            const msgContainer = document.getElementById('chatMessages');
            if (msgContainer) msgContainer.parentElement.scrollTop = msgContainer.parentElement.scrollHeight;
            
            // Start polling if adminId is known
            if (adminId) {
                pollMessages();
                chatInterval = setInterval(pollMessages, 3000);
            }
        }
    });
}

if (closeChatBtn && chatWindow) {
    closeChatBtn.addEventListener('click', () => {
        chatWindow.classList.remove('show');
        clearInterval(chatInterval);
    });
}

// Initialize Login Prompt click trigger inside chat widget
const chatLoginPromptBtn = document.getElementById('chatLoginPromptBtn');
if (chatLoginPromptBtn) {
    chatLoginPromptBtn.addEventListener('click', () => {
        chatWindow.classList.remove('show');
        clearInterval(chatInterval);
        closeAllModals();
        if (loginModal) loginModal.classList.add('show');
    });
}

// Handle Guest Chat Initialization
if (chatInitForm) {
    chatInitForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const username = document.getElementById('chatGuestName').value.trim();
        if (!username) return;

        try {
            const formData = new FormData();
            formData.append('username', username);
            const res = await fetch('api_chat.php?action=init_guest', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            
            if (data.status === 'success') {
                // Hide welcome screen, show chat messages
                document.getElementById('chatGuestScreen').style.display = 'none';
                const msgsContainer = document.getElementById('chatMessages');
                if (msgsContainer) msgsContainer.style.display = 'flex';
                const footer = document.getElementById('chatFooter');
                if (footer) footer.style.display = 'block';
                
                // Add welcome message
                msgsContainer.innerHTML = `
                    <div class="message system">
                        <div class="message-text">Halo ${escapeHTML(data.username)}! Ada yang bisa kami bantu hari ini?</div>
                    </div>
                `;
                
                if (!adminId) await fetchAdminId();
                
                // Start polling
                if (adminId) {
                    pollMessages();
                    clearInterval(chatInterval);
                    chatInterval = setInterval(pollMessages, 3000);
                }
            } else {
                showToast("Gagal", data.message || "Gagal memulai chat", "error");
            }
        } catch (err) {
            console.error('Chat init error:', err);
        }
    });
}

// Poll / Fetch Messages
async function pollMessages() {
    if (!adminId) await fetchAdminId();
    if (!adminId) return;

    try {
        const res = await fetch(`api_chat.php?action=fetch&partner_id=${adminId}`);
        const data = await res.json();
        
        if (data.status === 'success') {
            const messages = data.messages;
            const chatMessages = document.getElementById('chatMessages');
            
            if (!chatMessages) return;

            // Rebuild messages HTML
            let html = `
                <div class="message system">
                    <div class="message-text">Konsultasi Anda dengan Admin Qais Studio aktif.</div>
                </div>
            `;
            
            messages.forEach(msg => {
                const isSent = parseInt(msg.sender_id) !== adminId;
                const time = new Date(msg.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                
                html += `
                    <div class="message ${isSent ? 'sent' : 'received'}">
                        <div class="message-text">${escapeHTML(msg.message)}</div>
                        <div class="message-time">${time}</div>
                    </div>
                `;
            });
            
            chatMessages.innerHTML = html;

            // Scroll if new messages arrived
            if (messages.length > lastMessageCount) {
                chatBody.scrollTop = chatBody.scrollHeight;
                lastMessageCount = messages.length;
            }
        }
    } catch (err) {
        console.error('Error polling chat:', err);
    }
}

// Send Message
if (chatSendForm) {
    chatSendForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const message = chatInput.value.trim();
        
        if (!adminId) await fetchAdminId();
        
        if (!message || !adminId) return;

        try {
            const formData = new FormData();
            formData.append('message', message);
            formData.append('receiver_id', adminId);

            chatInput.value = '';

            const res = await fetch('api_chat.php?action=send', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            
            if (data.status === 'success') {
                pollMessages();
            } else {
                console.error('Failed to send:', data.message);
            }
        } catch (err) {
            console.error('Error sending message:', err);
        }
    });
}

// Helper to escape HTML tags to avoid XSS
function escapeHTML(str) {
    return str.replace(/[&<>'"]/g, 
        tag => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            "'": '&#39;',
            '"': '&quot;'
        }[tag] || tag)
    );
}

// Initialize admin fetching on page load if user already has session
window.addEventListener('DOMContentLoaded', () => {
    fetchAdminId().then(() => {
        const chatMessages = document.getElementById('chatMessages');
        if (chatMessages && chatWindow.classList.contains('show')) {
            pollMessages();
            chatInterval = setInterval(pollMessages, 3000);
        }
    });
});

// --- BOOKING SERVICE HANDLERS ---
function bookPackage(packageId, packageName) {
    if (!isLoggedIn) {
        showToast("Akses Terbatas", "Silakan login terlebih dahulu untuk melakukan booking paket.", "error");
        closeAllModals();
        if (loginModal) loginModal.classList.add('show');
        return;
    }

    const modal = document.getElementById('bookingModal');
    const packInput = document.getElementById('bookPackageName');
    const packIdInput = document.getElementById('bookPackageId');
    if (modal && packInput) {
        closeAllModals();
        packInput.value = packageName;
        if (packIdInput) {
            packIdInput.value = packageId;
        }
        modal.classList.add('show');
    }
}

// Close booking modal trigger
const closeBookingModalBtn = document.getElementById('closeBookingModalBtn');
if (closeBookingModalBtn) {
    closeBookingModalBtn.addEventListener('click', closeAllModals);
}

// Close if clicked outside
window.addEventListener('click', (e) => {
    const modal = document.getElementById('bookingModal');
    if (e.target === modal) {
        closeAllModals();
    }
});

