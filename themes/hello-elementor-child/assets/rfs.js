jQuery(document).ready(function ($) {
  jQuery(document).ajaxComplete(function (event, xhr, settings) {
    if (settings.url.indexOf("wc-ajax=checkout") > -1) {
      console.log("Checkout Response:", xhr.responseText);
    }
  });

  let $menu = $("nav.elementor-nav-menu--dropdown");
  let isOpen = false;

  // Menu toggle
  $(".elementor-menu-toggle").on("click", function (e) {
    e.stopPropagation();

    if (!isOpen) {
      $menu.addClass("active");
      isOpen = true;
    } else {
      $menu.removeClass("active");
      isOpen = false;
    }
  });

  // REMOVING COMMA
  $(".posted_in").html(function (index, html) {
    return html.replace(/,\s*/g, " ");
  });

  // SLIDER SINGLE COURSE
  $(".rfs-main-slider").slick({
    slidesToShow: 1,
    slidesToScroll: 1,
    arrows: false,
    asNavFor: ".rfs-thumb-slider",
    fade: true,
  });
  $(".rfs-thumb-slider").slick({
    slidesToShow: 4,
    slidesToScroll: 1,
    arrows: false,
    asNavFor: ".rfs-main-slider",
    focusOnSelect: true,
    centerMode: true,
  });

  // WRAPPING IN ONE DIV
  const enrollDiv = $(".wdm-enroll-me-div");
  const unlimitedDiv = $(".ldgr-unlimited-member-options");

  // Wrap both in a new parent div
  enrollDiv
    .add(unlimitedDiv)
    .wrapAll('<div class="rfs-group-enrollment-options"></div>');

  //SCROLLING EFFECTS
  $(window).on("scroll", function () {
    if ($(this).scrollTop() > 10) {
      $(".elementor-location-header .elementor-sticky--effects").addClass(
        "scrolled"
      );
    } else {
      $(".elementor-location-header .elementor-sticky--effects").removeClass(
        "scrolled"
      );
    }
  });

  //REVIEW SLIDER
  $(".rfs-course-review-wrapper").slick({
    dots: true,
    arrows: true,
    infinite: true,
    speed: 500,
    slidesToShow: 3,
    slidesToScroll: 1,
    autoplay: true,
    autoplaySpeed: 3000, // 3s delay
    adaptiveHeight: true, // adjust height per slide
    responsive: [
      {
        breakpoint: 1024,
        settings: {
          slidesToShow: 2,
          slidesToScroll: 1,
        },
      },
      {
        breakpoint: 768,
        settings: {
          slidesToShow: 1,
          slidesToScroll: 1,
        },
      },
    ],
  });

  //AUTHOR BOX
  var $authorBox = $(".rfs-author-box");
  var $dropdown = $("#rfs-profile-menu-dropdown");

  // Toggle dropdown on click
  $authorBox.on("click", function (e) {
    e.stopPropagation();
    $dropdown.toggleClass("active");
  });

  // Close when clicking outside
  $(document).on("click", function (e) {
    if (
      !$authorBox.is(e.target) &&
      $authorBox.has(e.target).length === 0 &&
      !$dropdown.is(e.target) &&
      $dropdown.has(e.target).length === 0
    ) {
      $dropdown.removeClass("active");
    }
  });

  // sunder code starts
  $("#group_email_content_form").on("submit", function (e) {
    e.preventDefault();

    var editorContent = tinymce.get("group_email_content").getContent();

    // let content = $("#group_email_content").val();
    let groupId = $("#cpm_group_id").val();

    if (groupId == "") {
      alert("Missing group id. Please try again.");
      return;
    }

    if (editorContent == "") {
      alert("Please enter content");
      return;
    }

    // Show loader and disable buttons
    $(".rfs-email-loader").removeClass("hide");
    $("#group_email_send").prop("disabled", true).text("Saving...");
    $(".custom-email-cancel").prop("disabled", true);

    $.ajax({
      url: rfs_ajax.ajax_url,
      type: "POST",
      data: {
        action: "rfs_save_group_email_content",
        content: editorContent,
        group_id: groupId,
      },
      success: function (response) {
        // Hide loader and re-enable buttons
        $(".rfs-email-loader").addClass("hide");
        $("#group_email_send").prop("disabled", false).text("Save");
        $(".custom-email-cancel").prop("disabled", false);

        if (response.success) {
          $(".success-message").text(response.data);

          setTimeout(() => {
            $(".success-message").text("");
            // Close the popup after successful save
            $("#ldgr-custom-email-popup").removeClass("show");
          }, 2000);
        } else {
          // Show error message if response contains error
          $(".success-message")
            .css("color", "red")
            .text(response.data || "An error occurred while saving.");
          setTimeout(() => {
            $(".success-message").text("").css("color", "green");
          }, 3000);
        }
      },
      error: function (xhr, status, error) {
        // Hide loader and re-enable buttons
        $(".rfs-email-loader").addClass("hide");
        $("#group_email_send").prop("disabled", false).text("Save");
        $(".custom-email-cancel").prop("disabled", false);

        // Show error message
        $(".success-message")
          .css("color", "red")
          .text("Error: " + error);
        setTimeout(() => {
          $(".success-message").text("").css("color", "green");
        }, 3000);
      },
    });
  });

  // Custom Email Popup functionality
  $("#add-custom-email-btn").on("click", function (e) {
    e.preventDefault();
    $("#ldgr-custom-email-popup").addClass("show");
  });

  // Close popup when clicking the close icon
  $("#ldgr-custom-email-popup .ldgr-icon-Close").on("click", function () {
    $("#ldgr-custom-email-popup").removeClass("show");
  });

  // Close popup when clicking cancel button
  $(".custom-email-cancel").on("click", function () {
    $("#ldgr-custom-email-popup").removeClass("show");
  });

  // Close popup when clicking outside the popup content
  $("#ldgr-custom-email-popup").on("click", function (e) {
    if ($(e.target).is("#ldgr-custom-email-popup")) {
      $("#ldgr-custom-email-popup").removeClass("show");
    }
  });

  // Code for generating pie chart in group report tab starts here
  localStorage.setItem("pie_chart_tab_id", "");

  $(document).on("click", "#wdm_groups_tab li", function (e) {
    var tab_id = $(this).attr("data-tab");
    if (tab_id === "tab-2") {
      let tab_data = localStorage.getItem("pie_chart_tab_id");
      if (tab_data !== "tab-2") {
        localStorage.setItem("pie_chart_tab_id", tab_id);
        $("#wdm_ldgr_show_report").click();
      }
    }
  });

  $(document).on("click", "#wdm_ldgr_show_report", function (e) {
    e.preventDefault();
    const course_id = $("#wdm_ldgr_course_id").val();
    const group_id = ajax_object.group_id;
    if (course_id && group_id) {
      generatePieChart(course_id, group_id);
    } else {
      alert("Missing course or group ID.");
    }
  });

  function generatePieChart(course_id, group_id) {
    // make an ajax call to fetch the report
    $.ajax({
      url: ajax_object.ajax_url,
      type: "POST",
      data: {
        action: "wdm_fetch_group_report",
        course_id: course_id,
        group_id: group_id,
      },
      // beforeSend: function () {
      //   $(".ldgr-black-screen").css("display", "flex");
      // },
      success: function (response) {
        console.log("response", response);
        if (response.success) {
          const data = response.data;

          // Inject or reset the canvas
          $("#wdm_ldgr_group_pie_chart").html(
            '<canvas id="courseStatusChart"></canvas>'
          );
          // check if canvas is supported

          // Draw chart
          const ctx = document
            .getElementById("courseStatusChart")
            .getContext("2d");
          new Chart(ctx, {
            type: "pie",
            data: {
              labels: [
                "Completed and Passed",
                "Completed and Failed",
                "In Progress",
                "Not Started",
              ],
              datasets: [
                {
                  data: [
                    data.completed_passed,
                    data.completed_failed,
                    data.in_progress,
                    data.not_started,
                  ],
                  backgroundColor: [
                    "#4CAF50",
                    "#FF9800",
                    "#2196F3",
                    "#ee1b08ff",
                  ], // green, orange, red, cyan, pink
                },
              ],
            },
            options: {
              responsive: true,
              plugins: {
                legend: {
                  position: "bottom",
                },
              },
            },
          });
        } else {
          alert(response.data || "Failed to fetch report. Please try again.");
        }
      },
      complete: function () {
        // $(".ldgr-black-screen").css("display", "none");
      },
      error: function (xhr, status, error) {
        alert("Error: " + error);
        // $(".ldgr-black-screen").css("display", "none");
      },
    });
  }
  // Code for generating pie chart in group report tab starts here

  $(".ldgr-group-item").each(function () {
    const groupId = $(this).find("input[name='wdm_group_id']").val();
    const container = $(this).find(".group-pie-chart");

    $.ajax({
      url: rfs_ajax.ajax_url,
      type: "POST",
      data: {
        action: "rfs_fetch_group_report",
        group_id: groupId,
      },
      beforeSend: function () {
        container.addClass("loading");
      },
      success: function (response) {
        container.removeClass("loading");
        if (response.success) {
          const data = response.data;
          // set container height and width
          container.css({ width: "150px", height: "150px" });
          container.html("<canvas></canvas>");
          const ctx = container.find("canvas")[0].getContext("2d");

          new Chart(ctx, {
            type: "pie",
            data: {
              labels: ["Completed", "In Progress", "Not Started"],
              datasets: [
                {
                  data: [data.completed, data.in_progress, data.not_started],
                  backgroundColor: ["#4CAF50", "#FF9800", "#F44336"],
                },
              ],
            },
            options: {
              responsive: true,
              plugins: {
                legend: { position: "bottom" },
              },
            },
          });
        } else {
          container.html("<p>No report data found.</p>");
        }
      },
      error: function () {
        container.removeClass("loading");
        container.html("<p>Error loading chart data.</p>");
      },
    });
  });

  /**
   * Individual Email Popup Functionality
   */
  $(".ldgr-close-popup").on("click", function () {
    $(".ldgr-individual-email-popup").hide();
  });
  // individual email button click

  $(document).on("click", ".rfs-individual-email-btn", function (e) {
    e.preventDefault();

    var $button = $(this);
    var userId = $button.data("user-id");
    var buttonGroupId = $button.data("group-id");
    var status = $button.data("status");
    $.ajax({
      url: rfs_ajax.ajax_url,
      type: "POST",
      data: {
        action: "rfs_fetch_email_content_by_status",
        group_id: buttonGroupId,
        user_id: userId,
        status: status,
      },
      beforeSend: function () {
        // status.addClass("loading");
      },
      success: function (response) {
        var subject = response.data.subject;
        var content = response.data.body;
        console.log("content=>", content);

        $("#rfs-final-user-id").val(userId);
        $("#rfs-final-group-id").val(buttonGroupId);
        // status.removeClass("loading");

        // clear previous content
        $("#wdm-custom-email-sub").val("");
        $("#wdm-custom-individual-email-body").val("");

        $("#wdm-custom-email-sub").val(subject);

        let codebutton = $("#wdm-custom-individual-email-body-html"); // code
        let visualButton = $("#wdm-custom-individual-email-body-tmce");
        codebutton.click();
        $("#wdm-custom-individual-email-body").val(content);
        visualButton.click();
        console.log("executedd");
        // Ensure TinyMCE editor is ready and set content
        // if (
        //   typeof tinymce !== "undefined" &&
        //   tinymce.get("wdm-custom-individual-email-body")
        // ) {
        //   console.log("hhhhhhhhhhh");
        //   // Clear previous content
        //   tinymce.get("wdm-custom-individual-email-body").setContent("");

        //   // Set new content
        //   tinymce.get("wdm-custom-individual-email-body").setContent(content);
        //   // setTimeout(() => {
        //   //   tinymce
        //   //     .get("wdm-custom-individual-email-body")
        //   //     .setContent(content, { format: "html" });
        //   // }, 500);
        //   // Ensure visual mode is active (optional, if you want visual mode by default)
        //   // tinymce
        //   //   .get("wdm-custom-individual-email-body")
        //   //   .execCommand("mceFocus");
        //   // tinymce
        //   //   .get("wdm-custom-individual-email-body")
        //   //   .execCommand("mceSetContent", false, content);
        // } else {
        //   console.log("djdjdjdjdjdjdjdjdjddjdj");
        //   // Fallback for text mode or if TinyMCE isn't initialized
        //   $("#wdm-custom-individual-email-body").val(content);
        // }
        // $("#wdm-custom-individual-email-body").val(content);
        $(".ldgr-individual-email-popup").show();
        // $("#wdm-custom-individual-email-body-tmce").click();

        // tinymce.get("wdm-custom-email-body").setContent(body);
        console.log("response", response);
      },
      error: function (error) {
        console.log("error", error);
      },
    });
  });

  /**
   * Send Individual Email Button Click
   */
  $(document).on("click", ".rfs-send-individual-email-btn", function (e) {
    e.preventDefault();
    console.log("clicked button0");

    let user_id = $("#rfs-final-user-id").val();
    let group_id = $("#rfs-final-group-id").val();
    let subject = $("#wdm-custom-email-sub").val();
    let body = tinymce.get("wdm-custom-individual-email-body").getContent();

    // Ensure TinyMCE editor is ready and get content
    if (
      typeof tinymce !== "undefined" &&
      tinymce.get("wdm-custom-individual-email-body")
    ) {
      body = tinymce.get("wdm-custom-individual-email-body").getContent();
    } else {
      body = $("#wdm-custom-individual-email-body").val();
    }

    console.log(user_id, group_id, subject, body);
    if (!user_id || !group_id) {
      alert("Missing user or group ID. Please try again.");
      return;
    }
    if (subject.trim() === "") {
      alert("Please enter a subject.");
      return;
    }
    if (body.trim() === "") {
      alert("Please enter email body content.");
      return;
    }

    $.ajax({
      url: rfs_ajax.ajax_url,
      type: "POST",
      data: {
        action: "rfs_send_individual_user_email_custom",
        user_id: user_id,
        group_id: group_id,
        subject: subject,
        body: body,
      },
      beforeSend: function () {
        // Show spinner and disable button
        $(".rfs-email-spinner").removeClass("hide");
        $(".rfs-send-individual-email-btn").prop("disabled", true);
        $(".rfs-email-status-text").text("Sending...");
      },
      success: function (response) {
        if (response.success) {
          $(".rfs-email-status-text").text("Email sent successfully!");
          // Optionally close the popup after success
          setTimeout(() => {
            $(".ldgr-individual-email-popup").hide();
            $(".rfs-email-status-text").text("");
          }, 2000);
        } else {
          $(".rfs-email-status-text").text(
            "Failed to send email: " + (response.data || "Unknown error")
          );
        }
        $(".rfs-email-spinner").addClass("hide");
        $(".rfs-send-individual-email-btn").prop("disabled", false);
      },
      error: function () {
        $(".rfs-email-status-text").text(
          "Error sending email. Please try again."
        );
      },
    });
  });

  // check if page is manage-dashboard

  // course progress and team filter
  setTimeout(() => {
    if ($("#wdm_group").length === 0) {
      return;
    }

    var table = $("#wdm_group").DataTable();

    // Add custom filtering function
    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
      // Only apply to our table
      if (settings.nTable.id !== "wdm_group") {
        return true;
      }

      var progressFilter = $("#progress-filter").val();
      var teamFilter = $("#team-filter").val();

      // Get the row element
      var row = table.row(dataIndex).node();

      var rowStatus = $(row).attr("data-status");
      var rowTeam = $(row).attr("data-team");

      // Default: show row
      var show = true;

      // Progress filter
      if (progressFilter !== "" && rowStatus !== progressFilter) {
        show = false;
      }

      // Team filter
      if (teamFilter !== "" && rowTeam !== teamFilter) {
        show = false;
      }

      return show;
    });

    // Redraw table when filters change
    $("#progress-filter, #team-filter").on("change", function () {
      table.draw();
    });
  }, 500);

  // close bulk email popup

  $(".ldgr-close-bulk-popup").on("click", function () {
    $(".ldgr-bulk-email-popup").hide();
  });
  // bulk email button click
  $("#bulk-email-btn").on("click", function (e) {
    e.preventDefault();
    // console.log("clicked bulk email button");

    // $("ldgr-bulk-email-popup").style("display", "block");

    var selectedUsers = [];
    var filterStatus = $("#progress-filter").val();

    // Get all checked checkboxes
    $(
      '#wdm_group tbody input[type="checkbox"][name="bulk_select"]:checked'
    ).each(function () {
      var userId = $(this).data("user_id");
      var groupId = $(this).data("group_id");
      var row = $(this).closest("tr");
      var status = row.attr("data-status");

      selectedUsers.push({
        user_id: userId,
        group_id: groupId,
        status: status,
      });
    });

    if (selectedUsers.length === 0) {
      alert("Please select at least one user to send reminders.");
      return;
    }
    $(".ldgr-bulk-email-popup").show();
  });

  // send bulk email button click
  $(".rfs-send-bulk-email-btn").on("click", function (e) {
    e.preventDefault();
    var selectedUsers = [];
    var filterStatus = $("#progress-filter").val();

    // Get all checked checkboxes
    $(
      '#wdm_group tbody input[type="checkbox"][name="bulk_select"]:checked'
    ).each(function () {
      var userId = $(this).data("user_id");
      var groupId = $(this).data("group_id");
      var row = $(this).closest("tr");
      var status = row.attr("data-status");

      selectedUsers.push({
        user_id: userId,
        group_id: groupId,
        status: status,
      });
    });

    if (selectedUsers.length === 0) {
      alert("Please select at least one user to send reminders.");
      return;
    }

    let subject = $("#wdm-custom-bulk-email-sub").val();
    let body = tinymce.get("wdm-custom-bulk-email-body").getContent();

    // Ensure TinyMCE editor is ready and get content
    if (
      typeof tinymce !== "undefined" &&
      tinymce.get("wdm-custom-bulk-email-body")
    ) {
      body = tinymce.get("wdm-custom-bulk-email-body").getContent();
    } else {
      body = $("#wdm-custom-bulk-email-body").val();
    }

    // Confirm before sending
    // if (
    //   !confirm(
    //     "Send reminder emails to " + selectedUsers.length + " selected user(s)?"
    //   )
    // ) {
    //   return;
    // }

    // Show loading state
    $(this).prop("disabled", true).text("Sending...");

    // Send AJAX request
    $.ajax({
      url: ajaxurl, // WordPress AJAX URL
      type: "POST",
      data: {
        action: "rfs_send_bulk_reminder_emails",
        users: selectedUsers,
        subject: subject,
        body: body,
        // nonce: wdm_data.nonce || "", // Add nonce if available
      },
      beforeSend: function () {
        // Show spinner and disable button
        $(".rfs-email-spinner").removeClass("hide");
        $(".rfs-send-bulk-email-btn").prop("disabled", true);
        $(".rfs-email-status-text").text("Sending...");
      },
      success: function (response) {
        if (response.success) {
          $(".rfs-email-status-text").text("Email sent successfully!");
          // Optionally close the popup after success
          setTimeout(() => {
            $(".ldgr-bulk-email-popup").hide();
            $(".rfs-send-bulk-email-btn").prop("disabled", false);
            $(".rfs-email-status-text").text("");
          }, 2000);
        } else {
          $(".rfs-email-status-text").text(
            "Failed to send email: " + (response.data || "Unknown error")
          );
        }
        $(".rfs-email-spinner").addClass("hide");
      },
      error: function () {
        alert("An error occurred while sending emails. Please try again.");
      },
      complete: function () {
        $("#bulk-email-btn").prop("disabled", false).text("Bulk Send Reminder");
      },
    });
  });

  // single course page on group name change starts ========================
  $(document).on("change", ".ldgr_dynamic_options_select", function () {
    if ($(this).val() == "increase_seats") {
      const selectedText = "Select Group Name";
      const parent = $(".ldgr-grp-info");
      let group_element = parent.find($(".ldgr-g-val"));
      $(group_element).text(selectedText);
    }
  });

  $(document).on("change", ".ldgr_dynamic_values_select", function () {
    if ($(this).val() == "") {
      return;
    }

    const selectedText = $(this).find("option:selected").text().trim();
    const parent = $(".ldgr-grp-info");
    let group_element = parent.find($(".ldgr-g-val"));
    // let group_name = parent.find($(".ldgr-g-val").text());
    // let currentText = $(group_name).text().trim();
    // currentText = currentText.replace(/(Select Group Name)+/g, "").trim();
    $(group_element).text(selectedText);
  });
  // single course page on group name change emds ========================

  // group email reminder settings starts here

  $(document).on("click", ".rfs-save-email", function (e) {
    e.preventDefault();
    // $(".rfs-email-status-text").text("");
    const $button = $(this);
    const $statusText = $button
      .closest("div")
      .find(".rfs-email-status-message")
      .find(".rfs-email-status-text");

    // $statusText.text("test");
    // console.log($statusText);
    // return;
    $statusText.text("");

    const type = $(this).data("type");
    const group_id = $('input[name="ldgr_group_id"]').val();
    const nonce = $("#ldgr_email_settings_nonce_field").val();

    let data = {
      action: "ldgr_save_email_settings",
      nonce: nonce,
      group_id: group_id,
      save_type: type,
    };

    if (type === "custom_enrolment") {
      data.enrolled_user_custom_email_template =
        tinyMCE.get("group_email_content")?.getContent() ||
        $("#group_email_content").val();
    }

    if (type === "not_started") {
      data.course_not_started_email_sub = $("#course-not-started-email-sub")
        .val()
        .trim();
      data.course_not_started_email_body =
        tinyMCE.get("course-not-started-email-body")?.getContent() ||
        $("#course-not-started-email-body").val();
      data.course_not_started_reminder_days = $(
        "#course_not_started_reminder_days"
      ).val();
    }

    if (type === "not_completed") {
      data.course_not_completed_email_sub = $("#course-not-completed-email-sub")
        .val()
        .trim();
      data.course_not_completed_email_body =
        tinyMCE.get("course-not-completed-email-body")?.getContent() ||
        $("#course-not-completed-email-body").val();
      data.course_not_completed_reminder_days = $(
        "#course_not_completed_reminder_days"
      ).val();
    }

    $.ajax({
      url: rfs_ajax.ajax_url,
      type: "POST",
      data: data,
      beforeSend: function () {
        $statusText.text("Saving...");
      },
      success: function (response) {
        if (response.success) {
          $statusText.text("Saved successfully!").css("color", "green");
        } else {
          $statusText.text("Error: " + response.data).css("color", "red");
        }
      },
      error: function () {
        $statusText.text("Something went wrong!").css("color", "red");
      },
    });
  });

  // $("#ldgr_group_email_reminders_setting").on("submit", function (e) {
  //   e.preventDefault();
  //   return;
  //   $(".rfs-email-status-text").text("");
  //   const group_id = $('input[name="ldgr_group_id"]').val();

  //   const course_not_started_email_sub = $("#course-not-started-email-sub")
  //     .val()
  //     .trim();
  //   const course_not_started_email_body =
  //     tinyMCE.get("course-not-started-email-body")?.getContent().trim() ||
  //     $("#course-not-started-email-body").val().trim();

  //   const course_not_completed_email_sub = $("#course-not-completed-email-sub")
  //     .val()
  //     .trim();
  //   const course_not_completed_email_body =
  //     tinyMCE.get("course-not-completed-email-body")?.getContent().trim() ||
  //     $("#course-not-completed-email-body").val().trim();

  //   const course_not_started_reminder_days = $(
  //     "#course_not_started_reminder_days"
  //   ).val();
  //   const course_not_completed_reminder_days = $(
  //     "#course_not_completed_reminder_days"
  //   ).val();

  //   const enrolledUserCustomEmailTemplate = tinymce
  //     .get("group_email_content")
  //     .getContent();

  //   let errorMsg = "";

  //   // Validation for "Not Started" email
  //   if (
  //     (course_not_started_email_sub && !course_not_started_email_body) ||
  //     (!course_not_started_email_sub && course_not_started_email_body)
  //   ) {
  //     errorMsg +=
  //       "Please provide both Subject and Body for 'Course Not Started' reminder, or leave both blank.\n";
  //   }

  //   // Validation for "Not Completed" email
  //   if (
  //     (course_not_completed_email_sub && !course_not_completed_email_body) ||
  //     (!course_not_completed_email_sub && course_not_completed_email_body)
  //   ) {
  //     errorMsg +=
  //       "Please provide both Subject and Body for 'Course Not Completed' reminder, or leave both blank.\n";
  //   }

  //   // If any validation error found, show message and stop submission
  //   if (errorMsg) {
  //     $(".rfs-email-status-text").text(errorMsg);
  //     $(".rfs-email-status-text").css("color", "red");

  //     // alert(errorMsg);
  //     return;
  //   }

  //   const data = {
  //     action: "ldgr_save_email_settings",
  //     nonce: $("#ldgr_email_settings_nonce_field").val(),
  //     group_id: group_id,
  //     course_not_started_email_sub: $("#course-not-started-email-sub").val(),
  //     course_not_started_email_body:
  //       tinyMCE.get("course-not-started-email-body")?.getContent() ||
  //       $("#course-not-started-email-body").val(),
  //     course_not_completed_email_sub: $(
  //       "#course-not-completed-email-sub"
  //     ).val(),
  //     course_not_completed_email_body:
  //       tinyMCE.get("course-not-completed-email-body")?.getContent() ||
  //       $("#course-not-completed-email-body").val(),
  //     course_not_started_reminder_days: $(
  //       "#course_not_started_reminder_days"
  //     ).val(),
  //     // course_not_started_second_reminder: $(
  //     //   "#course_not_started_second_reminder"
  //     // ).val(),
  //     course_not_completed_reminder_days: $(
  //       "#course_not_completed_reminder_days"
  //     ).val(),
  //     // course_not_completed_second_reminder: $(
  //     //   "#course_not_completed_second_reminder"
  //     // ).val(),
  //     enrolled_user_custom_email_template: enrolledUserCustomEmailTemplate,
  //   };

  //   $.ajax({
  //     url: rfs_ajax.ajax_url,
  //     type: "POST",
  //     data: data,
  //     beforeSend: function () {
  //       $(".rfs-email-status-text").text("Saving...");
  //     },
  //     success: function (response) {
  //       if (response.success) {
  //         $(".rfs-email-status-text").text("Settings saved successfully!");
  //         $(".rfs-email-status-text").css("color", "green");
  //       } else {
  //         $(".rfs-email-status-text").text("Error: " + response.data);
  //         $(".rfs-email-status-text").css("color", "red");
  //       }
  //     },
  //     error: function () {
  //       $(".rfs-email-status-text").text("Something went wrong!");
  //       $(".rfs-email-status-text").css("color", "red");
  //     },
  //   });
  // });

  /**
   * Bulk remove users
   */

  $("#bulk_remove_user").click(function (e) {
    e.preventDefault();

    if (jQuery('#wdm_group tbody input[type="checkbox"]:checked').length == 0) {
      alert(wdm_data.no_user_selected);
      return false;
    }

    var removal_message = wdm_data.are_you_sure_plural;
    if (!confirm(removal_message)) {
      return false;
    }

    var user_ids = [];
    var group_ids = [];
    var stop_process = false;
    jQuery('#wdm_group tbody input[type="checkbox"]:checked').each(function () {
      if (
        jQuery(this)
          .closest("td")
          .siblings("td.ldgr-actions")
          .find("a")
          .hasClass("request_sent")
      ) {
        return;
      }
      // get table row data-status attribute
      var row = jQuery(this).closest("tr");
      var status = row.attr("data-status");
      console.log("status", status);
      if (status != "not_started") {
        alert('Only users with "Not Started" status can be removed in bulk.');
        // stop whole process
        return false; // continue to next iteration
      }

      // jQuery(this).closest('td.select_action').siblings('td.ldgr-actions').append('<img id="wdm_ajax_loader" src="' + wdm_data.ajax_loader + '">');
      jQuery(this)
        .closest("td.select_action")
        .siblings("td.ldgr-actions .dashicons-update")
        .removeClass("hide");

      user_ids.push(jQuery(this).data("user_id"));
      group_ids.push(jQuery(this).data("group_id"));
    });

    if (user_ids.length === 0) {
      return false;
    }

    if (group_ids.length === 0) {
      return false;
    }

    // console.log(user_ids, group_ids);
    // // return;
    jQuery.ajax({
      type: "post",
      dataType: "json",
      url: wdm_data.ajaxurl,
      data: {
        action: "bulk_unenrollment",
        user_ids: user_ids,
        group_ids: group_ids,
      },
      timeout: 30000,
      success: function (response) {
        jQuery.each(response, function (id, value) {
          jQuery.each(value, function (status, message) {
            switch (status) {
              case "success":
                snackbar(message);
                if (wdm_data.admin_approve == "on") {
                  jQuery("#wdm_search_submit").submit();
                } else {
                  jQuery(
                    '#wdm_group tr td.ldgr-actions a[data-user_id = "' +
                      id +
                      '"].wdm_remove'
                  ).addClass("request_sent");
                  jQuery(
                    '#wdm_group tr td.ldgr-actions a[data-user_id = "' +
                      id +
                      '"].wdm_remove'
                  ).text(wdm_data.request_sent);
                  // jQuery('#wdm_group tr td.ldgr-actions a[data-user_id = "'+id+'"].wdm_remove').siblings('#wdm_ajax_loader').remove();
                  jQuery(
                    '#wdm_group tr td.ldgr-actions a[data-user_id = "' +
                      id +
                      '"].wdm_remove'
                  )
                    .siblings(".dashicons-update")
                    .addClass("hide");
                  jQuery(
                    '#wdm_group tr td.ldgr-actions a[data-user_id = "' +
                      id +
                      '"].wdm_remove'
                  ).removeClass("wdm_remove");
                  jQuery(
                    '#wdm_group tr td.select_action input[data-user_id = "' +
                      id +
                      '"]'
                  ).trigger("click");
                }
                break;
              case "error":
                snackbar(message);
                // jQuery('#wdm_group tr td.ldgr-actions a[data-user_id = "'+id+'"].wdm_remove').siblings('#wdm_ajax_loader').remove();
                jQuery(
                  '#wdm_group tr td.ldgr-actions a[data-user_id = "' +
                    id +
                    '"].wdm_remove'
                )
                  .siblings(".dashicons-update")
                  .addClass("hide");
                break;
            }
          });
        });
        wdm_datatable.draw(false);
        jQuery('#wdm_group thead input[name="select_all"]').attr(
          "checked",
          false
        );
      },
    });
  });

  /**
   * Single remove user
   */
  jQuery("body").on("click", ".wdm_remove_user", function (e) {
    e.preventDefault();
    var temp = jQuery(this);
    var row = jQuery(this).closest("tr");
    var status = row.attr("data-status");
    console.log("status", status);
    if (status != "not_started") {
      alert('Only users with "Not Started" status can be removed.');
      // stop whole process
      return false; // continue to next iteration
    }

    sendRemovalRequestCustom(temp);
  });

  function sendRemovalRequestCustom(temp) {
    if (temp.hasClass("request_sent")) {
      return false;
    }
    var student_name = temp
      .parent()
      .siblings('td[data-title="Name"]')
      .text()
      .trim();
    if (!student_name.length) {
      temp
        .parent()
        .siblings("td")
        .each(function (ind, obj) {
          if ("Name" === jQuery(obj).data("title")) {
            student_name = jQuery(obj).text().trim();
          }
        });
    }
    var removal_message = wdm_data.are_you_sure;
    if (0 === student_name.length) {
      removal_message = removal_message.replace("{user}", "");
      removal_message = removal_message.replace(
        "the following user",
        wdm_data.student_singular
      );
    }

    var removal_message = removal_message.replace("{user}", student_name);
    if (confirm(removal_message)) {
      // jQuery(temp).parent().append('<img id="wdm_ajax_loader" src="' + wdm_data.ajax_loader + '">');
      var user_id = jQuery(temp).data("user_id");
      var group_id = jQuery(temp).data("group_id");
      var nonce = jQuery(temp).data("nonce");

      jQuery.ajax({
        type: "post",
        dataType: "json",
        url: wdm_data.ajaxurl,
        data: {
          action: "wdm_group_unenrollment",
          user_id: user_id,
          group_id: group_id,
          nonce: nonce,
        },
        timeout: 30000,
        beforeSend: function () {
          temp.siblings(".dashicons-update").removeClass("hide");
        },
        complete: function () {
          temp.siblings(".dashicons-update").addClass("hide");
        },
        success: function (response) {
          jQuery.each(response, function (status, message) {
            switch (status) {
              case "success":
                snackbar(message);
                if (wdm_data.admin_approve == "on") {
                  jQuery("#wdm_search_submit").trigger("submit");
                } else {
                  temp.removeClass("wdm_remove");
                  temp.addClass("request_sent");
                  temp.text(wdm_data.request_sent);
                }

                break;
              case "error":
                snackbar(message);
                temp.siblings(".dashicons-update").addClass("hide");
                break;
            }
          });
          wdm_datatable.draw(false);
        },
        error: function () {
          alert(wdm_data.error_msg);
        },
      });
    }
  }

  jQuery("#ldgr-add-users-submit-custom").on("click", function () {
    if (!validateAddUserFormDataCustom()) {
      return;
    }

    // Store reference to the button
    var $button = jQuery(this);

    // Check if button is already disabled
    if ($button.prop("disabled")) {
      return;
    }

    // if (!window.validateAddUserFormData()) {
    //   return;
    // }

    // Disable the button and store original text
    var originalText = $button.text();
    $button.prop("disabled", true);
    $button.text("Processing..."); // Optional: change button text

    var email = [];
    jQuery("[name='wdm_members_email[]']").each(function () {
      email.push(jQuery(this).val());
    });

    jQuery.ajax({
      type: "post",
      dataType: "json",
      url: wdm_data.ajaxurl,
      data: {
        action: "new_user_validation",
        email: email,
        group_id: wdm_data.group_id,
      },
      timeout: 30000,
      success: function (response) {
        if (typeof response.users != "undefined" && response.users !== null) {
          jQuery("[name='wdm_members_email[]']").each(function () {
            if (jQuery.inArray(jQuery(this).val(), response.users) !== -1) {
              jQuery(this).siblings(".ldgr-field-error").html(response.msg);
              jQuery(this).siblings(".ldgr-field-error").show();
              jQuery(this)
                .siblings(".ldgr-field-error")
                .attr("display", "block");
            }
          });

          // Re-enable button on validation error
          $button.prop("disabled", false);
          $button.text(originalText);
        } else {
          jQuery("form#wdm_add_user_fields").trigger("submit");
          // Button stays disabled as form is submitting
        }
      },
      error: function (jqXHR, textStatus, errorThrown) {
        console.log(textStatus, errorThrown);

        // Re-enable button on error
        $button.prop("disabled", false);
        $button.text(originalText);
      },
    });
  });

  var validateAddUserFormDataCustom = function () {
    var valid = true;

    //Text-Box validations.
    jQuery("form#wdm_add_user_fields div.ldgr-add-user .ldgr-textbox").each(
      function (ind, obj) {
        if (jQuery(obj).val().length == 0) {
          jQuery(obj)
            .siblings(".ldgr-field-error")
            .html(wdm_data.empty_msg)
            .show();
          valid = false;
        } else {
          jQuery(obj).siblings(".ldgr-field-error").html(wdm_data).show();
        }
      }
    );

    //Email Validation
    var email = jQuery(
      '#wdm_add_user_fields input[name="wdm_members_email[]"]'
    ).val();
    if (
      /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/.test(
        email
      )
    ) {
      jQuery('#wdm_add_user_fields input[name="wdm_members_email[]"]')
        .siblings(".ldgr-field-error")
        .html(wdm_data)
        .show();
    } else {
      jQuery('#wdm_add_user_fields input[name="wdm_members_email[]"]')
        .siblings(".ldgr-field-error")
        .html(wdm_data.invalid_email)
        .show();
      valid = false;
    }

    //Dynamic textbox field validation
    jQuery(
      "form#wdm_add_user_fields div.ldgr-add-user .ldgr-dynamic-textbox"
    ).each(function (ind, obj) {
      if (obj.required) {
        if (jQuery(obj).val().length == 0) {
          jQuery(obj)
            .siblings(".ldgr-field-error")
            .html(wdm_data.empty_msg)
            .show();
          valid = false;
        } else {
          jQuery(obj).siblings(".ldgr-field-error").html(wdm_data).show();
        }
      }
    });

    //Dynamic number field validation
    jQuery(
      "form#wdm_add_user_fields div.ldgr-add-user .ldgr-dynamic-number"
    ).each(function (ind, obj) {
      if (obj.required) {
        if (jQuery(obj).val().length == 0) {
          jQuery(obj)
            .siblings(".ldgr-field-error")
            .html(wdm_data.invalid_number)
            .show();
          valid = false;
        } else if (/\D/.test(jQuery(obj).val())) {
          jQuery(obj)
            .siblings(".ldgr-field-error")
            .html(wdm_data.invalid_number)
            .show();
          valid = false;
        } else {
          jQuery(obj).siblings(".ldgr-field-error").html(wdm_data).show();
        }
      }
    });

    //Dynamic textarea field validation
    jQuery(
      "form#wdm_add_user_fields div.ldgr-add-user .ldgr-dynamic-textarea"
    ).each(function (ind, obj) {
      if (obj.required) {
        if (jQuery(obj).val().length == 0) {
          jQuery(obj)
            .siblings(".ldgr-field-error")
            .html(wdm_data.required_textarea)
            .show();
          valid = false;
        } else {
          jQuery(obj).siblings(".ldgr-field-error").html(wdm_data).show();
        }
      }
    });

    //Dynamic fields checkbox Validation
    if (jQuery(".ldgr-dynamic-checkbox.required").length > 0) {
      // loop through each checkbox and validate
      jQuery(".ldgr-dynamic-checkbox.required").each(function (ind, obj) {
        if (!obj.checked) {
          jQuery(obj)
            .siblings(".ldgr-field-error")
            .html(wdm_data.required_checkbox)
            .show();
          valid = false;
        } else {
          jQuery(obj).siblings(".ldgr-field-error").html(wdm_data).show();
        }
      });
    }

    return valid;
  };

  // hiding the group name field in single product page starts here.
  if ($(".ldgr_dynamic_options_select").length > 0) {
    $(".ldgr_dynamic_options_select").parent("div").hide();
  }
  if ($(".ldgr_dynamic_values_select").length > 0) {
    setTimeout(() => {
      $(".ldgr_dynamic_values_select").parent("div").hide();
    }, 500);
  }

  if ($('input[name="ldgr_group_name"]').length > 0) {
    $('input[name="ldgr_group_name"]').parent("div").hide();
  }

  $("#wdm_gr_group").click(function () {
    if ($(".ldgr_dynamic_options_select").length > 0) {
      setTimeout(() => {
        $(".ldgr_dynamic_options_select").parent("div").hide();
      }, 500);
    }
    if ($(".ldgr_dynamic_values_select").length > 0) {
      setTimeout(() => {
        $(".ldgr_dynamic_values_select").parent("div").hide();
      }, 500);
    }

    if ($('input[name="ldgr_group_name"]').length > 0) {
      setTimeout(() => {
        $('input[name="ldgr_group_name"]').parent("div").hide();
      }, 500);
    }
  });

  // hiding the group name field in single product page ends here.

  // setTimeout(() => {
  //               jQuery('.ldgr_dynamic_values_select').val('<?php echo $first_group_id; ?>').trigger('change');
  //           }, 500)
  //       } else {
  //           console.log('===============');
  //           console.log(jQuery('input[name="ldgr_group_name"]').length)

  //           setTimeout(() => {
  //               const $field = jQuery('input[name="ldgr_group_name"]');
  //               $field.val("<?php echo $product_title ?: ''; ?>")
  //                   .trigger('input')
  //                   .trigger('change');
  //               // $field.prop('readonly', true);
  //           }, 500);

  // company section starts==============================
  $("#company-edit").on("click", function (e) {
    $(".ldgr-company-section-popup").show();
  });
  $("#company-popup-close").on("click", function (e) {
    $(".ldgr-company-section-popup").hide();
  });

  $("#company-logo").on("change", function (event) {
    let file = event.target.files[0];

    if (file) {
      let reader = new FileReader();

      reader.onload = function (e) {
        $("#company-logo-preview").attr("src", e.target.result).show();
      };

      reader.readAsDataURL(file);
    }
  });

  $(document).on("click", "#ldgr-company-popup-save", function () {
    // let file = $("#lgdr-upload-logo").files[0];
    let file = $("#company-logo")[0].files[0];
    let company_name = $("#company-name").val();
    if (!file && !company_name) {
      alert("Please upload a logo or enter a company name");
    }
    // console.log("uploaded");
    let formData = new FormData();
    formData.append("action", "ldgr_upload_company_details");
    formData.append("file", file);
    formData.append("company_name", company_name);

    $.ajax({
      url: wdm_data.ajaxurl,
      type: "POST",
      data: formData,
      processData: false,
      contentType: false,

      beforeSend: function () {
        console.log("Uploading...");
        $("#ldgr-company-popup-save").prop("disabled", true);
        $("#ldgr-company-popup-save").text("Uploading...");
      },

      success: function (response) {
        if (response.success) {
          alert(response.data.message);
          console.log("Image URL:", response.data.image_url);
        } else {
          alert(response.data.message);
        }
        location.reload();

        $("#ldgr-company-popup-save").prop("disabled", false);
        $("#ldgr-company-popup-save").text("Save");
      },

      error: function (err) {
        $("#ldgr-company-popup-save").prop("disabled", false);
        $("#ldgr-company-popup-save").text("Save");
        alert("Upload failed.");
        console.log(err);
      },
    });
  });

  // sunder code ends

  // Course Report Download functionality
  $(document).on("click", ".download-user-report", function (e) {
    e.preventDefault();

    var $button = $(this);
    var groupId = $button.data("group_id");

    if (!groupId) {
      alert("Group ID not found. Please try again.");
      return;
    }

    // Show loading state
    var originalText = $button.text();
    $button.text("Generating Report...").prop("disabled", true);

    $.ajax({
      url: rfs_ajax.ajax_url,
      type: "POST",
      data: {
        action: "rfs_download_group_course_report",
        group_id: groupId,
        nonce: rfs_ajax.nonce,
      },
      success: function (response) {
        if (response.success) {
          // Create download link
          var link = document.createElement("a");
          link.href =
            "data:text/csv;charset=utf-8," +
            encodeURIComponent(response.data.csv);
          link.download = response.data.filename;
          document.body.appendChild(link);
          link.click();
          document.body.removeChild(link);
        } else {
          alert("Error: " + (response.data || "Failed to generate report"));
        }
      },
      error: function (xhr, status, error) {
        alert("Error generating report: " + error);
      },
      complete: function () {
        // Restore button state
        $button.text(originalText).prop("disabled", false);
      },
    });
  });

  // ADDING WRAPPER DIV

  $(".ldgr-actions").each(function () {
    var td = $(this);
    // Create wrapper
    var wrapper = $('<div class="rfs-action-wrap-td"></div>');
    // Move all children INTO wrapper
    td.children().appendTo(wrapper);
    // Append wrapper back into td
    td.append(wrapper);
  });

  // OPEN CHATBOT
  $(".rfs-product-support").on("click", function () {
    $("#wp-chatbot-ball").click();
  });

  // EMPTY HIDDEN
  $(".wdm-select-wrapper .gr-left, .gr-edit .wdm_search_submit button").each(
    function () {
      let $el = $(this);

      // Case 1: empty div (like <div class="gr-left"></div>)
      if ($el.is(".wdm-select-wrapper .gr-left") && $el.text().trim() === "") {
        $el.hide();
      }

      // Case 2: button with only <i> (no text)
      if (
        $el.is(".gr-edit .wdm_search_submit button") &&
        $el.children().length === 1 &&
        $el.children("i").length === 1 &&
        $el.text().trim() === ""
      ) {
        $el.hide();
      }
    }
  );

  // PIE CHART
  const colGap = 220; // horizontal gap
  const rowGap = 25; // vertical gap
  const perRow = 2; // legends per row (2 columns)

  $(".ue_pie_chart g[column-id]").each(function (i) {
    const col = i % perRow;
    const row = Math.floor(i / perRow);
    const x = col * colGap;
    const y = row * rowGap;

    $(this).attr("transform", `translate(${x}, ${y})`);
  });

  /**
   * Wait until Elementor and Swiper are ready
   */
  function waitForSwiperAndElementor(callback) {
    if (
      typeof Swiper !== "undefined" &&
      typeof elementorFrontend !== "undefined"
    ) {
      callback();
    } else {
      setTimeout(function () {
        waitForSwiperAndElementor(callback);
      }, 200); // Retry every 200ms
    }
  }
});

jQuery(window).on("elementor/frontend/init", function () {
  if (window.innerWidth < 768) {
    elementorFrontend.elementsHandler.attachHandler("sticky", {
      onInit: function () {
        if (this.$element.hasClass("rfs-no-sticky-res")) {
          this.sticky.destroy(); // fully disables sticky on mobile
        }
      },
    });
  }
});

// jQuery(document).ready(function ($) {
//   var buttonMoved = false; // Flag to track if button has been moved

//   // Function to move the button
//   function moveButton() {
//     // If already moved, don't do it again
//     if (buttonMoved) {
//       return;
//     }

//     var button = $("#bulk_remove_user");
//     var targetDiv = $("#wdm_group_wrapper");

//     // Check if both elements exist
//     if (button.length && targetDiv.length) {
//       // Append the button to the div
//       button.prepend(targetDiv);
//       console.log("Button moved successfully");
//       buttonMoved = true; // Set flag to true

//       // Disconnect observer since we're done
//       if (typeof observer !== "undefined") {
//         observer.disconnect();
//       }
//     }
//   }

//   // Try immediately on page load
//   moveButton();

//   // Also try after a short delay (for dynamic content)
//   setTimeout(moveButton, 500);

//   // Watch for DOM changes (if content loads via AJAX)
//   var observer = new MutationObserver(function (mutations) {
//     moveButton();
//   });

//   // Observe the body for changes
//   observer.observe(document.body, {
//     childList: true,
//     subtree: true,
//   });
// });

jQuery(function ($) {
  const $tableRows = $("#wdm_group tbody tr");
  const $chartBox = $("#enroll-chart-box");

  let pieChart = null;

  function generateCounts(selectedProgress = "", selectedTeam = "") {
    let counts = {
      not_started: 0,
      in_progress: 0,
      completed_passed: 0,
      completed: 0,
    };

    $tableRows.each(function () {
      const row = $(this);
      const rowStatus = row.data("status");
      const rowTeam = row.data("team");

      // TEAM FILTER
      if (selectedTeam !== "" && rowTeam !== selectedTeam) return;

      // PROGRESS FILTER
      if (selectedProgress !== "" && rowStatus !== selectedProgress) return;

      if (rowStatus === "not_started") counts.not_started++;
      if (rowStatus === "in_progress") counts.in_progress++;
      if (rowStatus === "completed_passed") counts.completed_passed++;
      if (rowStatus === "completed") counts.completed++;
    });

    return counts;
  }

  function renderChart(counts) {
    const ctx = document.getElementById("enrollPieChart").getContext("2d");

    // Destroy old chart before creating a new one
    if (pieChart) {
      pieChart.destroy();
    }

    pieChart = new Chart(ctx, {
      type: "pie",
      data: {
        labels: [
          "Not Started",
          "In Progress",
          "Completed Passed",
          "Completed Failed",
        ],
        datasets: [
          {
            data: [
              counts.not_started,
              counts.in_progress,
              counts.completed_passed,
              counts.completed,
            ],
            backgroundColor: ["#F44336", "#FF9800", "#4CAF50", "#D32F2F"],
            borderWidth: 1,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: "right",
            labels: {
              boxWidth: 12,
              padding: 8,
            },
          },
        },
      },
    });
  }

  function updatePieChart() {
    const selectedProgress = $("#progress-filter").val();
    const selectedTeam = $("#team-filter").val();

    const counts = generateCounts(selectedProgress, selectedTeam);
    renderChart(counts);
  }

  // 👉 INITIAL LOAD — SHOW ALL DATA
  const initialCounts = generateCounts();
  renderChart(initialCounts);

  // 👉 FILTER CHANGE
  $("#progress-filter, #team-filter").on("change", updatePieChart);
});
