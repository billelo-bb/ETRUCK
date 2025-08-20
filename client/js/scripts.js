function showSection(sectionId, event) {
    const sections = document.querySelectorAll('.section');
    sections.forEach(section => section.classList.remove('active'));
    const selectedSection = document.getElementById(sectionId);
    selectedSection.classList.add('active');

    const links = document.querySelectorAll('.sidebar a');
    links.forEach(link => link.classList.remove('active'));
    event.currentTarget.classList.add('active');
    
    event.preventDefault();
}

function showVehicleDetails(vehicleId) {
    const details = document.getElementById(`details-${vehicleId}`);
    const overlay = document.getElementById('overlay');
    details.style.display = 'block';
    overlay.style.display = 'block';
}

function hideVehicleDetails(vehicleId) {
    const details = document.getElementById(`details-${vehicleId}`);
    const overlay = document.getElementById('overlay');
    details.style.display = 'none';
    overlay.style.display = 'none';
}

function hideAllDetails() {
    const details = document.querySelectorAll('.vehicle-details');
    const overlay = document.getElementById('overlay');
    details.forEach(detail => detail.style.display = 'none');
    overlay.style.display = 'none';
}

function showReservationForm(vehicleId) {
    hideAllDetails();
    const form = document.getElementById('reservation-form');
    document.getElementById('vehicle-id').value = vehicleId;
    fetchAvailableDrivers();
    form.style.display = 'block';
    document.getElementById('overlay').style.display = 'block';
}

function hideReservationForm() {
    document.getElementById('reservation-form').style.display = 'none';
    document.getElementById('overlay').style.display = 'none';
}

function fetchAvailableDrivers() {
    fetch('get_drivers.php')
        .then(response => {
            if (!response.ok) throw new Error('Network error');
            return response.json();
        })
        .then(drivers => {
            const select = document.getElementById('chauffeur');
            select.innerHTML = '<option value="">No Driver</option>';
            drivers.forEach(driver => {
                if (driver.disponibilite === 'Available') {
                    const option = document.createElement('option');
                    option.value = driver.idChauffeur;
                    option.text = `${driver.nom} ${driver.prenom} (${driver.experience} years exp)`;
                    select.appendChild(option);
                }
            });
        })
        .catch(error => {
            console.error('Error fetching drivers:', error);
            showNotification('Failed to load drivers', 'error');
        });
}

function showEditForm() {
    document.getElementById('profile-view').style.display = 'none';
    document.getElementById('profile-edit').style.display = 'block';
}

function hideEditForm() {
    document.getElementById('profile-edit').style.display = 'none';
    document.getElementById('profile-view').style.display = 'block';
}

function showNotification(message, type) {
    const activeSection = document.querySelector('.section.active');
    if (!activeSection) return;

    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    activeSection.appendChild(notification);

    setTimeout(() => {
        notification.classList.add('visible');
    }, 100);

    setTimeout(() => {
        notification.classList.remove('visible');
        setTimeout(() => notification.remove(), 500);
    }, 3000);
}

document.getElementById('reserve-vehicle-form')?.addEventListener('submit', function(event) {
    const startDate = new Date(document.getElementById('start-date').value);
    const endDate = new Date(document.getElementById('end-date').value);
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    if (startDate < today) {
        event.preventDefault();
        showNotification('Start date cannot be earlier than today', 'error');
        return;
    }

    if (endDate <= startDate) {
        event.preventDefault();
        showNotification('End date must be later than start date', 'error');
        return;
    }
});

window.onload = function() {
    const successMessage = '<?php echo isset($_SESSION['success']) ? addslashes(htmlspecialchars($_SESSION['success'])) : ''; ?>';
    const errorMessage = '<?php echo isset($_SESSION['error']) ? addslashes(htmlspecialchars($_SESSION['error'])) : ''; ?>';
    
    if (successMessage) {
        showNotification(successMessage, 'success');
        <?php unset($_SESSION['success']); ?>
    }
    if (errorMessage) {
        showNotification(errorMessage, 'error');
        <?php unset($_SESSION['error']); ?>
    }
};