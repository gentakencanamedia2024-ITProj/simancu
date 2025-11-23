angular.module('app').controller('dashboardCtrl', function($scope, Data, $state, UserService, $location) {
    var user = UserService.getUser();
    if (user === null) {
        $location.path('/login');
    }

    $scope.form = {};
    $scope.form.periode = {
        startDate: new Date(),
        endDate: new Date()
    };
    $scope.form.periode_cuti = {
        startDate: new Date(),
        endDate: new Date()
    };
    $scope.form.periode_sanksi = {
        startDate: new Date(),
        endDate: new Date()
    };
    $scope.form.periode_pelatihan = {
        startDate: new Date(),
        endDate: new Date()
    };
    $scope.form.periode_masuk = {
        startDate: new Date(),
        endDate: new Date()
    };
    $scope.form.allPeriode = true;
    Data.get("t_ijin/listCut").then(function(result) {
        $scope.listCuti = result.data;
    });
    Data.get("t_ijin/totalIzin").then(function(result) {
        $scope.listizin = result.data.izin;
        $scope.bulan = result.data.bulan;
    });
    Data.get("m_karyawan/lamakerja").then(function (result) {
        $scope.lamaKerja = result.data;
    });
    Data.get("m_cuti/listCuti").then(function(result) {
        $scope.getCuti = result.data;
    });

    $scope.getMasukKeluar = function(){
        var param = {
            'startDate': moment($scope.form.periode_masuk.startDate).format('YYYY-MM-DD'),
            'endDate': moment($scope.form.periode_masuk.endDate).format('YYYY-MM-DD'),
            'allPeriode' : $scope.form.allPeriode
        };
        Data.get("site/totalMasukKeluar",param).then(function(result) {
            $scope.chartMasukKeluar = {
                type: "hbar",
                plot: {
                    styles: ["green", "red" ]
                },
                series: [{
                    values: [result.data.masuk, result.data.keluar]
                }],
                "scale-x": {
                    "values": ["Masuk", "Keluar"],
                    "line-color": "none",
                    "tick": {
                        "visible": false
                    },
                    "item": {
                        "width": 200,
                        "text-align": "left",
                        "offset-x": 206,
                        "offset-y": 0,
                        "font-color": "#FFFFFF",
                        "font-family": "Arial",
                        "font-size": "14px",
                        "padding-bottom": "15px"
                    },
                    "guide": {
                        "visible": false
                    }
                },
            };
        });
    };

    $scope.getMasukKeluar();

    $scope.optionDate0 = {
        locale: {
            format: "DD-MM-YYYY",
            separator : " s/d "
        },
        eventHandlers: {
            'apply.daterangepicker': function(event, picker) {
                $scope.getMasukKeluar();
            }
        }
    };
    $scope.optionDate1 = {
        locale: {
            format: "DD-MM-YYYY",
            separator : " s/d "
        },
        eventHandlers: {
            'apply.daterangepicker': function(event, picker) {
                $scope.getJumlahSakit();
            }
        }
    };
    $scope.optionDate2 = {
        locale: {
            format: "DD-MM-YYYY",
            separator : " s/d "
        },
        eventHandlers: {
            'apply.daterangepicker': function(event, picker) {
                $scope.getJumlahCuti();
            }
        }
    };
    $scope.optionDate3 = {
        locale: {
            format: "DD-MM-YYYY",
            separator : " s/d "
        },
        eventHandlers: {
            'apply.daterangepicker': function(event, picker) {
                $scope.getJumlahSanksi();
            }
        }
    };
    $scope.optionDate4 = {
        locale: {
            format: "DD-MM-YYYY",
            separator : " s/d "
        },
        eventHandlers: {
            'apply.daterangepicker': function(event, picker) {
                $scope.getJumlahPelatihan();
            }
        }
    };
    
    /*
        $scope.form.periode_cuti = {};
        $scope.form.periode_cuti.startDate = new Date();
        $scope.form.periode_cuti.endDate = new Date();

        $scope.form.periode_sanksi = {};
        $scope.form.periode_sanksi.startDate = new Date();
        $scope.form.periode_sanksi.endDate = new Date();

        $scope.form.periode_pelatihan = {};
        $scope.form.periode_pelatihan.startDate = new Date();
        $scope.form.periode_pelatihan.endDate = new Date();*/
    $scope.getJumlahSakit = function() {
        var param = {
            'startDate': moment($scope.form.periode.startDate).format('YYYY-MM-DD'),
            'endDate': moment($scope.form.periode.endDate).format('YYYY-MM-DD'),
            'type' : $scope.form.type_tidak_cuti
        };
        Data.get("site/jumlahSakit", param).then(function(result) {
            if (result.status_code == 200) {
                $scope.jumlahSakit = {
                    type: "pie",
                    title: {
                        fontSize: "14px;"
                    },
                    plotarea: {
                        'margin-top': "10%"
                    },
                    /*legend: {
                        layout: "2x4", //this should center it on mid
                        position: "50%",
                        borderColor: "transparent",
                        marker: {
                            borderRadius: 10,
                            borderColor: "transparent"
                        }
                    },*/
                    series: result.data,
                    plot: {
                        valueBox: {
                            placement: 'out',
                            text: '%t',
                            fontFamily: "Open Sans"
                        }
                    }
                    // "background-color": "#003849",
                    /*plot: {
                        valueBox: {
                            "placement": "in",
                            "text": "%t\n%npv%"
                        }
                    }*/
                };
            } else {
                $rootScope.alert("Terjadi kesalahan", setErrorMessage(result.errors), "error");
            }
        });
    }
    $scope.getJumlahSakit();
    $scope.getJumlahCuti = function() {
        var param = {
            'startDate': moment($scope.form.periode_cuti.startDate).format('YYYY-MM-DD'),
            'endDate': moment($scope.form.periode_cuti.endDate).format('YYYY-MM-DD'),
            'type' : $scope.form.type_cuti
        };
        Data.get("site/jumlahCuti", param).then(function(result) {
            if (result.status_code == 200) {
                $scope.jumlahCuti = {
                    type: "pie",
                    title: {
                        fontSize: "14px;"
                    },
                    plotarea: {
                        'margin-top': "10%"
                    },
                    /*legend: {
                        layout: "2x4", //this should center it on mid
                        position: "50%",
                        borderColor: "transparent",
                        marker: {
                            borderRadius: 10,
                            borderColor: "transparent"
                        }
                    },*/
                    series: result.data,
                    plot: {
                        valueBox: {
                            placement: 'out',
                            text: '%t',
                            fontFamily: "Open Sans"
                        }
                    }
                };
            } else {
                $rootScope.alert("Terjadi kesalahan", setErrorMessage(result.errors), "error");
            }
        });
    }
    $scope.getJumlahCuti();
    $scope.getJumlahSanksi = function() {
        var param = {
            'startDate': moment($scope.form.periode_sanksi.startDate).format('YYYY-MM-DD'),
            'endDate': moment($scope.form.periode_sanksi.endDate).format('YYYY-MM-DD')
        };
        Data.get("site/jumlahSanksi", param).then(function(result) {
            if (result.status_code == 200) {
                $scope.jumlahSanksi = {
                    type: "pie",
                    title: {
                        fontSize: "14px;"
                    },
                    plotarea: {
                        'margin-top': "10%"
                    },
                    /*legend: {
                        layout: "2x4", //this should center it on mid
                        position: "50%",
                        borderColor: "transparent",
                        marker: {
                            borderRadius: 10,
                            borderColor: "transparent"
                        }
                    },*/
                    series: result.data,
                    plot: {
                        valueBox: {
                            placement: 'out',
                            text: '%t',
                            fontFamily: "Open Sans"
                        }
                    }
                };
            } else {
                $rootScope.alert("Terjadi kesalahan", setErrorMessage(result.errors), "error");
            }
        });
    }
    $scope.getJumlahSanksi();
    $scope.getJumlahPelatihan = function() {
        var param = {
            'startDate': moment($scope.form.periode_pelatihan.startDate).format('YYYY-MM-DD'),
            'endDate': moment($scope.form.periode_pelatihan.endDate).format('YYYY-MM-DD')
        };
        Data.get("site/jumlahPelatihan", param).then(function(result) {
            if (result.status_code == 200) {
                $scope.jumlahPelatihan = {
                    type: "pie",
                    title: {
                        fontSize: "14px;"
                    },
                    plotarea: {
                        'margin-top': "10%"
                    },
                    /*legend: {
                        layout: "2x4", //this should center it on mid
                        position: "50%",
                        borderColor: "transparent",
                        marker: {
                            borderRadius: 10,
                            borderColor: "transparent"
                        }
                    },*/
                    series: result.data,
                    plot: {
                        valueBox: {
                            placement: 'out',
                            text: '%t',
                            fontFamily: "Open Sans"
                        }
                    }
                };
            } else {
                $rootScope.alert("Terjadi kesalahan", setErrorMessage(result.errors), "error");
            }
        });
    }
    $scope.getJumlahPelatihan();
});