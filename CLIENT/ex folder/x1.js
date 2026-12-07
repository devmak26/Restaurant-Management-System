function showSection(id) {
      const sections = document.querySelectorAll('.main_slide3');
      sections.forEach(section => section.classList.remove('active'));
      document.getElementById(id).classList.add('active');
    }