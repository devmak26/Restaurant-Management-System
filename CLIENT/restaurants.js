//header
const searchicon2 = document.getElementById('searchicon2');
const searchBox = document.getElementById('searchinput2');

searchicon2.addEventListener('click', function () {
  if (searchBox.style.display === 'flex') {
    searchBox.style.display = 'none';
  } else {
    searchBox.style.display = 'flex';
  }
});


// Contact Us
 document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('form').addEventListener('submit', function(e) {
      e.preventDefault();
      alert("Message sent successfully!");
      this.reset(); // clear the form
    });
  });

// fooodmenu
 function showSection(id) {
      const sections = document.querySelectorAll('.main_slide3');
      sections.forEach(section => section.classList.remove('active'));
      document.getElementById(id).classList.add('active');
    }

// gallery
function gallerySection(id) {
      const sections = document.querySelectorAll('.gallery_slide');
      sections.forEach(section => section.classList.remove('active'));
      document.getElementById(id).classList.add('active');
    }

//book table
 document.getElementById("book").addEventListener("submit", function(e) {
  e.preventDefault();
  const name = document.getElementById("name").value;
  alert("Thank you, " + name + "! Your table has been booked.");
  this.reset();
});



    