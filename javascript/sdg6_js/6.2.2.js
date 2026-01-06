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
                customClass: {
                    confirmButton: "my-custom-confirm",
                    cancelButton: "my-custom-cancel",
                },
            }).then((result) => {
                if (result.isConfirmed) {
                    submitForm();
                }
            });
        }

                    function submitForm() {
                // Retrieve form data
                var monthlyWaterConsumption = $("#monthlyWaterConsumptionPerCapita").val();
                var annualWaterConsumption = $("#annualWaterConsumptionPerCapita").val();
                var dailyWaterConsumption = $("#dailyWaterConsumptionPerCapita").val();
                var selectedYear = $("select[name='year']").val(); // Get the selected year
            
                // Check the form data before sending it
                console.log("Form Data: ", monthlyWaterConsumption, annualWaterConsumption, dailyWaterConsumption, selectedYear);
            
                $.ajax({
                    type: "POST",
                    url: "../../../../../../process/save/sdg_6/save_6.2.2.php",
                    data: {
                        monthly_water_consumption_per_capita: monthlyWaterConsumption,
                        annual_water_consumption_per_capita: annualWaterConsumption,
                        daily_water_consumption_per_capita: dailyWaterConsumption,
                        year: selectedYear // Include year
                    },
                    success: function (response) {
                        Swal.fire("Success!", "Your data has been submitted.", "success");
                        $("form")[0].reset(); // Clear the form
                        setTimeout(function () {
                            window.location.href =
                                "../../../../../../pages/office/office-dashboard.php";
                        }, 1500); // 1.5 seconds
                    },
                    error: function (xhr, status, error) {
                        console.error("AJAX error:", status, error);
                        Swal.fire(
                            "Error!",
                            "There was an error submitting your data: " + error,
                            "error"
                        );
                    },
                });
            }