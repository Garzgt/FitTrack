<link rel="stylesheet" href="section/style/members.css">
<div class="members-container px-4 px-md-5">
    <div class="members-header">
        <h2>Members</h2>
        <div class="members-controls">
            <div class="search-group">
                <span class="search-icon"><i class="bi bi-search"></i></span>
                <input type="text" id="member-search" placeholder="Search members...">
            </div>
            <div class="filter-group">
                <label for="member-status" class="filter-label">Status</label>
                <select id="member-status">
                    <option value="">All</option>
                    <option value="active">Active</option>
                    <option value="pending">Pending</option>
                    <option value="expired">Expired</option>
                </select>
            </div>
        </div>
    </div>
    <div class="members-table-wrap">
        <table class="table members-table">
            <thead>
                <tr>
                    <th>Profile</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Membership Plan</th>
                    <th>Status</th>
                    <th>End Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="members-tbody">
                <!-- Table rows will be loaded here via AJAX -->
            </tbody>
        </table>
    </div>
</div>