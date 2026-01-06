function confirmSubmission() {
          Swal.fire({
            title: "Are you sure?",
            text: "Once submitted, you will not be able to change the data!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3e8e41",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, submit it!",
            cancelButtonText: "No, cancel!",
          }).then((result) => {
            if (result.isConfirmed) {
              submitForm();
            }
          });
        }
        
        function submitForm() {
          var formData = new FormData($("form")[0]);
        
          $.ajax({
            type: "POST",
            url: "../../../../../../process/update/update_1.3.1.php", // Update URL as needed
            data: formData,
            processData: false,
            contentType: false,
            dataType: "json",
            success: function (response) {
              console.log("Response from server:", response);
        
              if (response.success || response.status === 'success') {
                Swal.fire("Success!", response.message || "Data submitted successfully.", "success");
              } else {
                Swal.fire(
                  "Error!",
                  response.message || "An unknown error occurred",
                  "error"
                );
              }
            },
            error: function (xhr, status, error) {
              console.error("AJAX error:", status, error);
              console.log("Response text:", xhr.responseText);
              console.log("Status code:", xhr.status);
        
              // Try to parse the response to get more details
              let errorMessage = "There was an error submitting your data. Please try again later.";
              try {
                const response = JSON.parse(xhr.responseText);
                if (response.message) {
                  errorMessage = response.message;
                }
              } catch (e) {
                console.log("Could not parse response as JSON");
              }
        
              Swal.fire(
                "Error!",
                errorMessage,
                "error"
              );
            },
          });
        }