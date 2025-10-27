window.initMembersEvents = function() {
    const searchInput = document.getElementById('member-search');
    const statusSelect = document.getElementById('member-status');
    let debounceTimer = null;

    function reloadMembers() {
        const searchValue = searchInput.value;
        const status = encodeURIComponent(statusSelect.value);
        let url = '../api/members_table.php?';
        if (searchValue.trim()) url += 'search=' + encodeURIComponent(searchValue.trim()) + '&';
        if (status) url += 'status=' + status;

        fetch(url)
            .then(res => res.text())
            .then(html => {
                document.getElementById('members-tbody').innerHTML = html;
                attachMemberActionEvents();
            })
            .catch(err => {
                document.getElementById('members-tbody').innerHTML = `<tr><td colspan="8" class="text-danger">Error loading members: ${err.message}</td></tr>`;
            });
    }

    function attachMemberActionEvents() {
        document.querySelectorAll('.view-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const memberId = this.getAttribute('data-id');
                viewMember(memberId);
            });
        });

        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const memberId = this.getAttribute('data-id');
                editMember(memberId);
            });
        });

        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const memberId = this.getAttribute('data-id');
                deleteMember(memberId);
            });
        });
    }

  function viewMember(memberId) {
    fetch(`../api/get_member.php?id=${memberId}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    title: `<span style="color:#ff7f50;font-size:2rem;font-weight:700;">${data.member.full_name}</span>`,
                    imageUrl: data.member.profile_picture
                        ? `data:image/jpeg;base64,${data.member.profile_picture}`
                        : '../img/logo.png',
                    imageWidth: 90,
                    imageHeight: 90,
                    imageAlt: 'Profile Picture',
                    html: `
                        <div style="text-align:center;">
                            <div><b>Email:</b> ${data.member.email}</div>
                            <div><b>Phone:</b> ${data.member.phone}</div>
                            <div><b>Plan:</b> ${data.member.plan_name || '-'}</div>
                            <div><b>Status:</b> ${data.member.membership_status || '-'}</div>
                            <div><b>End Date:</b> ${data.member.end_date || '-'}</div>
                        </div>
                    `,
                    showConfirmButton: true,
                    confirmButtonText: 'OK',
                    background: '#23252a',
                    color: '#fff'
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Could not load member details.',
                    background: '#23252a',
                    color: '#fff'
                });
            }
        });
}



function editMember(memberId) {
    fetch(`../api/get_member.php?id=${memberId}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    title: '<span style="color:#ff7f50;">Edit Member</span>',
                    html: `
                        <input id="swal-fullname" class="swal2-input" placeholder="Full Name" value="${data.member.full_name}">
                        <input id="swal-email" class="swal2-input" placeholder="Email" value="${data.member.email}">
                        <input id="swal-phone" class="swal2-input" placeholder="Phone" value="${data.member.phone}">
                    `,
                    focusConfirm: false,
                    showCancelButton: true,
                    confirmButtonText: 'OK',
                    cancelButtonText: 'Cancel',
                    background: '#23252a',
                    color: '#fff',
                    preConfirm: () => {
                        return {
                            full_name: document.getElementById('swal-fullname').value,
                            email: document.getElementById('swal-email').value,
                            phone: document.getElementById('swal-phone').value
                        }
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        const formData = new URLSearchParams();
                        formData.append('id', memberId);
                        formData.append('full_name', result.value.full_name);
                        formData.append('email', result.value.email);
                        formData.append('phone', result.value.phone);

                        fetch('../api/update_member.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: formData
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success',
                                    text: 'Member updated successfully.',
                                    background: '#23252a',
                                    color: '#fff'
                                });
                                reloadMembers();
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: data.message || 'Failed to update member.',
                                    background: '#23252a',
                                    color: '#fff'
                                });
                            }
                        });
                    }
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Could not load member details.',
                    background: '#23252a',
                    color: '#fff'
                });
            }
        });
}

    function deleteMember(memberId) {
        Swal.fire({
            title: '<span style="color:#ff7f50;">Delete Member?</span>',
            text: "Are you sure you want to delete this member?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ff7f50',
            cancelButtonColor: '#23252a',
            confirmButtonText: 'Yes, delete',
            cancelButtonText: 'Cancel',
            background: '#23252a',
            color: '#fff'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`../api/delete_member.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `id=${encodeURIComponent(memberId)}`
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: 'Member has been deleted.',
                            background: '#23252a',
                            color: '#fff'
                        });
                        reloadMembers();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to delete member.',
                            background: '#23252a',
                            color: '#fff'
                        });
                    }
                });
            }
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(reloadMembers, 250);
        });
    }
    if (statusSelect) {
        statusSelect.addEventListener('change', reloadMembers);
    }

    reloadMembers();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.initMembersEvents);
} else {
    window.initMembersEvents();
}