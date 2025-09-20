document.addEventListener("DOMContentLoaded", function () {
  const menuBtn = document.getElementById("menu-btn");
  const sidebar = document.getElementById("sidebar");
  const sidebarOverlay = document.getElementById("sidebar-overlay");
  const body = document.body;

  // Function to toggle the sidebar for all screen sizes
  const toggleSidebar = () => {
    if (window.innerWidth < 1024) {
      // Mobile behavior: use overlay
      body.classList.toggle("sidebar-open");
    } else {
      // Desktop behavior: collapse/expand sidebar
      body.classList.toggle("sidebar-collapsed");
    }
  };

  // Event listener for the menu button
  if (menuBtn) {
    menuBtn.addEventListener("click", (e) => {
      e.stopPropagation();
      toggleSidebar();
    });
  }

  // Event listener for the overlay to close the sidebar on mobile
  if (sidebarOverlay) {
    sidebarOverlay.addEventListener("click", () => {
      if (body.classList.contains("sidebar-open")) {
        body.classList.remove("sidebar-open");
      }
    });
  }
});
