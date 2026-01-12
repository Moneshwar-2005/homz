<script>
    function updateProjectStatus(token, status, actionName) {
        if (confirm(`Are you sure you want to ${actionName} this project?`)) {
            const formData = new FormData();
            formData.append('token', token);
            formData.append('status', status);
            fetch('<?= BASE_PATH ?>/api/project/update-status', {
                    method: 'POST',
                    body: formData
                })
                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        erpTable.load('salesTable');
                    } else {
                        alert(`Error: Could not ${actionName} project`);
                    }
                });
        }
    }

    function bookProject(token) {
        updateProjectStatus(token, 'booked', 'BOOK');
    }

    function holdProject(token) {
        updateProjectStatus(token, 'hold', 'HOLD');
    }

    function reactivateProject(token) {
        updateProjectStatus(token, 'active', 'REACTIVATE');
    }
</script>