/**
 * Convota Client-Side Script
 * Friendly Greek UI interactions, 24h formatting, Proxy Form toggles,
 * Pending submit guard, Accessible Modals & Live Polling
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Setup Base Path
    const metaBase = document.querySelector('meta[name="base-url"]')?.getAttribute('content');
    const basePath = (metaBase !== undefined && metaBase !== null ? metaBase : (window.location.pathname.startsWith('/convota') ? '/convota' : '')).replace(/\/$/, '');

    // 2. Tab Switching (Login Page & Proxy tabs)
    const tabButtons = document.querySelectorAll('[data-tab-target]');
    tabButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-tab-target');
            const tabGroup = this.closest('[data-tab-group]') || document;
            tabGroup.querySelectorAll('.tab-content').forEach(tc => tc.style.display = 'none');
            tabGroup.querySelectorAll('[data-tab-target]').forEach(b => {
                b.classList.remove('active');
                b.setAttribute('aria-selected', 'false');
            });

            const targetEl = document.getElementById(targetId);
            if (targetEl) targetEl.style.display = 'block';
            this.classList.add('active');
            this.setAttribute('aria-selected', 'true');
        });
    });

    // 3. Copy to Clipboard Utility
    document.querySelectorAll('[data-copy]').forEach(btn => {
        btn.addEventListener('click', function () {
            const textToCopy = this.getAttribute('data-copy');
            const originalText = this.textContent;
            const showDone = () => {
                this.textContent = '✓ Αντιγράφηκε!';
                setTimeout(() => { this.textContent = originalText; }, 2200);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(textToCopy).then(showDone).catch(() => {});
            } else {
                const ta = document.createElement('textarea');
                ta.value = textToCopy;
                ta.style.position = 'fixed';
                ta.style.left = '-9999px';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); showDone(); } catch (e) {}
                document.body.removeChild(ta);
            }
        });
    });

    // 4. Password Visibility Toggle
    document.querySelectorAll('[data-toggle-password]').forEach(btn => {
        btn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-toggle-password');
            const input = document.getElementById(targetId);
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            this.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            this.setAttribute('aria-label', isHidden ? 'Απόκρυψη κωδικού' : 'Εμφάνιση κωδικού');
            this.textContent = isHidden ? 'Απόκρυψη' : 'Εμφάνιση';
        });
    });

    // 5. Proxy Authorization Form Dynamic Toggles
    const proxyTypeRadios = document.querySelectorAll('input[name="proxy_type"]');
    const memberFields = document.getElementById('proxy-member-fields');
    const emailFields = document.getElementById('proxy-email-fields');
    const proxyUserSelect = document.getElementById('proxy_user_id');
    const proxyEmailInput = document.getElementById('proxy_email');

    function syncProxyType() {
        const selected = document.querySelector('input[name="proxy_type"]:checked')?.value || 'member';
        if (memberFields && emailFields) {
            const isMember = selected === 'member';
            memberFields.hidden = !isMember;
            emailFields.hidden = isMember;
            if (proxyUserSelect) proxyUserSelect.required = isMember;
            if (proxyEmailInput) proxyEmailInput.required = !isMember;
        }
    }
    if (proxyTypeRadios.length > 0) {
        proxyTypeRadios.forEach(r => r.addEventListener('change', syncProxyType));
        syncProxyType();
    }

    const scopeTypeRadios = document.querySelectorAll('input[name="scope_type"]');
    const meetingFields = document.getElementById('proxy-meeting-fields');
    const dateRangeFields = document.getElementById('proxy-daterange-fields');
    const meetingSelect = document.getElementById('proxy_meeting_id');
    const validFromInput = document.getElementById('valid_from');
    const validUntilInput = document.getElementById('valid_until');

    function syncScopeType() {
        const selected = document.querySelector('input[name="scope_type"]:checked')?.value || 'meeting';
        if (meetingFields && dateRangeFields) {
            const isMeeting = selected === 'meeting';
            meetingFields.hidden = !isMeeting;
            dateRangeFields.hidden = isMeeting;
            if (meetingSelect) meetingSelect.required = isMeeting;
            if (validFromInput) validFromInput.required = !isMeeting;
            if (validUntilInput) validUntilInput.required = !isMeeting;
        }
    }
    if (scopeTypeRadios.length > 0) {
        scopeTypeRadios.forEach(r => r.addEventListener('change', syncScopeType));
        syncScopeType();
    }

    // 6. Prevent Double Submit on Critical Forms
    document.querySelectorAll('form[data-prevent-double]').forEach(form => {
        form.addEventListener('submit', function () {
            const btn = form.querySelector('button[type="submit"]:not([disabled])');
            if (btn && !btn.dataset.submitted) {
                btn.dataset.submitted = '1';
                setTimeout(() => {
                    btn.disabled = true;
                    const busyLabel = btn.getAttribute('data-busy-text') || 'Αποθήκευση…';
                    btn.textContent = busyLabel;
                }, 0);
            }
        });
    });

    // 7. Live Voting Status Polling (Proposal Monitor Screen)
    const monitorContainer = document.getElementById('live-vote-monitor');
    if (monitorContainer) {
        const proposalId = monitorContainer.getAttribute('data-proposal-id');
        const pollInterval = 4000;

        function pollVotingStatus() {
            fetch(`${basePath}/api/voting-status?proposal_id=${encodeURIComponent(proposalId)}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.monitor) {
                    const m = data.monitor;
                    const totalVotedEl = document.getElementById('monitor-voted-count');
                    const totalEligibleEl = document.getElementById('monitor-eligible-count');
                    const pctEl = document.getElementById('monitor-percentage');
                    const barEl = document.getElementById('monitor-progress-bar');

                    if (totalVotedEl) totalVotedEl.textContent = m.total_voted;
                    if (totalEligibleEl) totalEligibleEl.textContent = m.total_eligible;
                    if (pctEl) pctEl.textContent = m.participation_percentage + '%';
                    if (barEl) barEl.style.width = m.participation_percentage + '%';

                    if (m.organizations && Array.isArray(m.organizations)) {
                        m.organizations.forEach(org => {
                            const badgeEl = document.getElementById(`org-badge-${org.organization_id}`);
                            if (badgeEl) {
                                if (org.has_voted) {
                                    badgeEl.className = 'badge badge-success';
                                    badgeEl.textContent = org.via_proxy ? '✓ ΨΗΦΙΣΕ (ΕΞΟΥΣ.)' : '✓ ΨΗΦΙΣΕ';
                                } else {
                                    badgeEl.className = 'badge badge-warning';
                                    badgeEl.textContent = 'ΕΚΚΡΕΜΕΙ';
                                }
                            }
                        });
                    }
                }
            })
            .catch(() => {});
        }

        setInterval(pollVotingStatus, pollInterval);
    }

    // 8. Live Quorum Status Polling (Meeting Presence Screen)
    const quorumContainer = document.getElementById('live-quorum-monitor');
    if (quorumContainer) {
        const meetingId = quorumContainer.getAttribute('data-meeting-id');
        const pollInterval = 5000;

        function pollQuorumStatus() {
            fetch(`${basePath}/api/quorum?meeting_id=${encodeURIComponent(meetingId)}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.quorum) {
                    const q = data.quorum;
                    const bannerEl = document.getElementById('quorum-banner-message');
                    const barEl = document.getElementById('quorum-progress-bar');
                    const boxEl = document.getElementById('quorum-banner-box');

                    if (bannerEl) bannerEl.textContent = q.status_message;
                    if (barEl) {
                        barEl.style.width = q.attendance_percentage + '%';
                        barEl.className = q.is_quorum_reached ? 'progress-bar success' : 'progress-bar warning';
                    }
                    if (boxEl) {
                        boxEl.className = q.is_quorum_reached ? 'quorum-banner met' : 'quorum-banner unmet';
                    }
                }
            })
            .catch(() => {});
        }

        setInterval(pollQuorumStatus, pollInterval);
    }

    // 9. Accessible About Modal Bindings
    document.querySelectorAll('[data-open-about]').forEach(el => {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            window.ConvotaAbout.open();
        });
    });
    document.querySelectorAll('[data-close-about]').forEach(el => {
        el.addEventListener('click', function () {
            window.ConvotaAbout.close();
        });
    });
});

// 10. Global About Modal Controller
window.ConvotaAbout = {
    lastFocused: null,
    open: function () {
        const modal = document.getElementById('convota-about-modal');
        if (modal) {
            this.lastFocused = document.activeElement;
            modal.hidden = false;
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            const closeBtn = modal.querySelector('.convota-modal-close');
            if (closeBtn) closeBtn.focus();
        }
    },
    close: function () {
        const modal = document.getElementById('convota-about-modal');
        if (modal) {
            modal.style.display = 'none';
            modal.hidden = true;
            document.body.style.overflow = '';
            if (this.lastFocused && typeof this.lastFocused.focus === 'function') {
                this.lastFocused.focus();
            }
        }
    }
};

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        window.ConvotaAbout.close();
    }
});

// 11. 24-hour Date/Time helper (no AM/PM)
window.convotaFormatTime24 = function (dateObj) {
    return dateObj.toLocaleTimeString('el-GR', { hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit' });
};
