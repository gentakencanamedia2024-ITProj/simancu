angular.module("app").config(["$stateProvider", "$urlRouterProvider", "$ocLazyLoadProvider", "$breadcrumbProvider",
    function($stateProvider, $urlRouterProvider, $ocLazyLoadProvider, $breadcrumbProvider) {
        $urlRouterProvider.otherwise("/dashboard");
        var timecache = new Date().getTime();
        $ocLazyLoadProvider.config({
            debug: false
        });
        $breadcrumbProvider.setOptions({
            prefixStateName: "app.main",
            includeAbstract: true,
            template: '<li class="breadcrumb-item" ng-repeat="step in steps" ng-class="{active: $last}" ng-switch="$last || !!step.abstract"><a ng-switch-when="false" href="{{step.ncyBreadcrumbLink}}">{{step.ncyBreadcrumbLabel}}</a><span ng-switch-when="true">{{step.ncyBreadcrumbLabel}}</span></li>'
        });
        $stateProvider.state("app", {
            abstract: true,
            templateUrl: "tpl/common/layouts/full.html",
            ncyBreadcrumb: {
                label: "Root",
                skip: true
            },
            resolve: {
                loadCSS: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(["fontawesome", "simplelineicon"]);
                    }
                ],
            }
        }).state("app.main", {
            url: "/dashboard",
            templateUrl: "tpl/dashboard/dashboard.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Home"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(["chart.js",'daterangepicker']).then(() => {
                            return $ocLazyLoad.load({
                                files: ["tpl/dashboard/dashboard.js?time=" + timecache]
                            });
                        });
                    }
                ]
            }
        }).state("app.generator", {
            url: "/generator",
            templateUrl: "tpl/generator/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Home"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(["chart.js"]).then(() => {
                            return $ocLazyLoad.load({
                                files: ["tpl/generator/index.js?time=" + timecache]
                            });
                        });
                    }
                ]
            }
        }).state("app.pemasukan", {
            url: "/pemasukan",
            templateUrl: "api/vendor/cahkampung/landa-acc/tpl/t_pemasukan/index.html?time=" + timecache,
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load({
                            files: ["api/vendor/cahkampung/landa-acc/tpl/t_pemasukan/index.js?time=" + timecache]
                        });
                    }
                ]
            }
        }).state("pengguna", {
            abstract: true,
            templateUrl: "tpl/common/layouts/full.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "User Login"
            },
            resolve: {
                loadCSS: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(["fontawesome", "simplelineicon", "iconflag"]);
                    }
                ],
                loadPlugin: ["$ocLazyLoad", function($ocLazyLoad) {}],
                authenticate: authenticate
            }
        }).state("pengguna.akses", {
            url: "/hak-akses",
            templateUrl: "tpl/m_akses/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Hak Akses"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load({
                            files: ["tpl/m_akses/index.js?time=" + timecache]
                        });
                    }
                ]
            }
        }).state("pengguna.user", {
            url: "/user",
            templateUrl: "tpl/m_user/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Pengguna"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load({
                            files: ["tpl/m_user/index.js?time=" + timecache]
                        });
                    }
                ]
            }
        }).state("pengguna.profil", {
            url: "/profil",
            templateUrl: "tpl/m_user/profile.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Profil Pengguna"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load({
                            files: ["tpl/m_user/profile.js?time=" + timecache]
                        });
                    }
                ]
            }
        }).state("master", {
            abstract: true,
            templateUrl: "tpl/common/layouts/full.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Data Master"
            },
            resolve: {
                loadCSS: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(["fontawesome", "simplelineicon", "iconflag"]);
                    }
                ],
                loadPlugin: ["$ocLazyLoad", function($ocLazyLoad) {}],
                authenticate: authenticate
            }
        }).state("master.struktur_organisasi", {
            url: "/struktur_organisasi",
            templateUrl: "tpl/m_struktur_organisasi/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Struktur Organisasi"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load({
                            files: ["tpl/m_struktur_organisasi/index.js?time=" + timecache]
                        });
                    }
                ]
            }
        }).state("master.asuransi", {
            url: "/asuransi",
            templateUrl: "tpl/m_asuransi/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Asuransi"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load({
                            files: ["tpl/m_asuransi/index.js?time=" + timecache]
                        });
                    }
                ]
            }
        }).state("master.pelatihan", {
            url: "/pelatihan",
            templateUrl: "tpl/m_pelatihan/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Pelatihan"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load({
                            files: ["tpl/m_pelatihan/index.js?time=" + timecache]
                        });
                    }
                ]
            }
        }).state("master.departemen", {
            url: "/departemen",
            templateUrl: "tpl/m_departemen/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Departemen"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load({
                            files: ["tpl/m_departemen/index.js?time=" + timecache]
                        });
                    }
                ]
            }
        }).state("master.unit_kerja", {
            url: "/unit_kerja",
            templateUrl: "tpl/m_unker/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Unit Kerja"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load({
                            files: ["tpl/m_unker/index.js?time=" + timecache]
                        });
                    }
                ]
            }
        }).state("master.jabatan", {
            url: "/jabatan",
            templateUrl: "tpl/m_jabatan/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Jabatan"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load({
                            files: ["tpl/m_jabatan/index.js?time=" + timecache]
                        });
                    }
                ]
            }
        }).state("master.profesi", {
            url: "/profesi",
            templateUrl: "tpl/m_profesi/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Profesi"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load({
                            files: ["tpl/m_profesi/index.js?time=" + timecache]
                        });
                    }
                ]
            }
        }).state("master.kalender", {
            url: "/kalender",
            templateUrl: "tpl/m_kalender/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Kalender"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(['daterangepicker']).then(() => {
                            return $ocLazyLoad.load({
                                files: ["tpl/m_kalender/index.js?time=" + timecache]
                            });
                        });
                    }
                ]
            }
        }).state("master.pengumuman", {
            url: "/pengumuman",
            templateUrl: "tpl/m_pengumuman/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Pengumuman"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load({
                            files: ["tpl/m_pengumuman/index.js?time=" + timecache]
                        });
                    }
                ]
            }
        }).state("master.bank", {
            url: "/bank",
            templateUrl: "tpl/m_bank/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Bank"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load({
                            files: ["tpl/m_bank/index.js?time=" + timecache]
                        });
                    }
                ]
            }
        }).state("master.cuti", {
            url: "/cuti",
            templateUrl: "tpl/m_cuti/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Cuti"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load({
                            files: ["tpl/m_cuti/index.js?time=" + timecache]
                        });
                    }
                ]
            }
        }).state("transaksi", {
            abstract: true,
            templateUrl: "tpl/common/layouts/full.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Data Transaksi"
            },
            resolve: {
                loadCSS: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(["fontawesome", "simplelineicon", "iconflag"]);
                    }
                ],
                loadPlugin: ["$ocLazyLoad", function($ocLazyLoad) {}],
                authenticate: authenticate
            }
        }).state("transaksi.mutasi_karyawan", {
            url: "/mutasi-karyawan",
            templateUrl: "tpl/t_mutasi_karyawan/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Mutasi Karyawan"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load({
                            files: ["tpl/t_mutasi_karyawan/index.js?time=" + timecache]
                        });
                    }
                ]
            }
        }).state("transaksi.karyawan", {
            url: "/karyawan",
            templateUrl: "tpl/m_karyawan/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Karyawan"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(["naif.base64", "angularFileUpload", "daterangepicker", "ngFileUpload"]).then(() => {
                            return $ocLazyLoad.load({
                                files: ["tpl/m_karyawan/index.js?time=" + timecache, "tpl/m_karyawan/riwayat.js?time=" + timecache]
                            });
                        });
                    }
                ]
            }
        }).state("transaksi.rencana_kerja", {
            url: "/rencana-kerja",
            templateUrl: "tpl/t_rencana_kerja/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Rencana Kerja"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(["daterangepicker"]).then(() => {
                            return $ocLazyLoad.load({
                                files: ["tpl/t_rencana_kerja/index.js?time=" + timecache]
                            });
                        });
                    }
                ]
            }
        }).state("transaksi.performa_kerja", {
            url: "/performa-kerja",
            templateUrl: "tpl/t_performa_kerja/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Performa Kerja"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(["daterangepicker"]).then(() => {
                            return $ocLazyLoad.load({
                                files: ["tpl/t_performa_kerja/index.js?time=" + timecache]
                            });
                        });
                    }
                ]
            }
        }).state("ijin", {
            abstract: true,
            templateUrl: "tpl/common/layouts/full.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Data Perizinan"
            },
            resolve: {
                loadCSS: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(["fontawesome", "simplelineicon", "iconflag"]);
                    }
                ],
                loadPlugin: ["$ocLazyLoad", function($ocLazyLoad) {}],
                authenticate: authenticate
            }
        }).state("ijin.pengajuan", {
            url: "/pengauan-ijin",
            templateUrl: "tpl/t_ijin/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Pengajuan Ijin"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(["naif.base64", "angularFileUpload", "daterangepicker", "ngFileUpload"]).then(() => {
                            return $ocLazyLoad.load({
                                files: ["tpl/t_ijin/index.js?time=" + timecache]
                            });
                        });
                    }
                ]
            }
        }).state("ijin.approve", {
            url: "/approve",
            templateUrl: "tpl/t_approval_ijin/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Approval Ijin"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(['daterangepicker']).then(() => {
                            return $ocLazyLoad.load({
                                files: ["tpl/t_approval_ijin/index.js?time=" + timecache]
                            });
                        });
                    }
                ]
            }
        }).state("laporan", {
            abstract: true,
            templateUrl: "tpl/common/layouts/full.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Data Laporan"
            },
            resolve: {
                loadCSS: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(["fontawesome", "simplelineicon", "iconflag"]);
                    }
                ],
                loadPlugin: ["$ocLazyLoad", function($ocLazyLoad) {}],
                authenticate: authenticate
            }
        }).state("laporan.jobdesk", {
            url: "/jobdesk",
            templateUrl: "tpl/l_jobdesk/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Jobdesk"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(['daterangepicker']).then(() => {
                        return $ocLazyLoad.load({
                            files: ["tpl/l_jobdesk/index.js?time=" + timecache]
                        });
                        });
                    }
                ]
            }
        }).state("laporan.riwayat_jabatan", {
            url: "/riwayat-jabatan",
            templateUrl: "tpl/l_riwayat_jabatan/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Riwayat Jabatan"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(['daterangepicker']).then(() => {
                        return $ocLazyLoad.load({
                            files: ["tpl/l_riwayat_jabatan/index.js?time=" + timecache]
                        });
                        });
                    }
                ]
            }
        })
        .state("laporan.pelatihan", {
            url: "/l-pelatihan",
            templateUrl: "tpl/l_pelatihan/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Daftar Pelatihan"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(['daterangepicker']).then(() => {
                        return $ocLazyLoad.load({
                            files: ["tpl/l_pelatihan/index.js?time=" + timecache]
                        });
                        });
                    }
                ]
            }
        })
        .state("laporan.ckinerja", {
            url: "/l-kinerja",
            templateUrl: "tpl/l_ckinerja/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Daftar Catatan Kinerja"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(['daterangepicker']).then(() => {
                        return $ocLazyLoad.load({
                            files: ["tpl/l_ckinerja/index.js?time=" + timecache]
                        });
                        });
                    }
                ]
            }
        }).state("laporan.asuransi", {
            url: "/l-asuransi",
            templateUrl: "tpl/l_asuransi/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Daftar Asuransi"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(['daterangepicker']).then(() => {
                        return $ocLazyLoad.load({
                            files: ["tpl/l_asuransi/index.js?time=" + timecache]
                        });
                        });
                    }
                ]
            }
        }).state("laporan.ijin", {
            url: "/l-ijin",
            templateUrl: "tpl/l_ijin/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Daftar Ijin"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(['daterangepicker']).then(() => {
                        return $ocLazyLoad.load({
                            files: ["tpl/l_ijin/index.js?time=" + timecache]
                        });
                        });
                    }
                ]
            }
        }).state("laporan.sisacuti", {
            url: "/l-sisacuti",
            templateUrl: "tpl/l_sisacuti/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Sisa Cuti"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(['daterangepicker']).then(() => {
                        return $ocLazyLoad.load({
                            files: ["tpl/l_sisacuti/index.js?time=" + timecache]
                        });
                        });
                    }
                ]
            }
        }).state("laporan.rpelatihan", {
            url: "/l-rpelatihan",
            templateUrl: "tpl/l_rpelatihan/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Riwayat Pelatihan"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(['daterangepicker']).then(() => {
                        return $ocLazyLoad.load({
                            files: ["tpl/l_rpelatihan/index.js?time=" + timecache]
                        });
                        });
                    }
                ]
            }
        }).state("laporan.penghargaan", {
            url: "/l-penghargaan",
            templateUrl: "tpl/l_penghargaan/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Riwayat Penghargaan"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(['daterangepicker']).then(() => {
                        return $ocLazyLoad.load({
                            files: ["tpl/l_penghargaan/index.js?time=" + timecache]
                        });
                        });
                    }
                ]
            }
        }).state("laporan.penerbitan_teguran", {
            url: "/l-penerbitan-teguran",
            templateUrl: "tpl/l_penerbitan_teguran/index.html?time=" + timecache,
            ncyBreadcrumb: {
                label: "Penerbitan Teguran"
            },
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(['daterangepicker']).then(() => {
                        return $ocLazyLoad.load({
                            files: ["tpl/l_penerbitan_teguran/index.js?time=" + timecache]
                        });
                        });
                    }
                ]
            }
        }).state("page", {
            abstract: true,
            templateUrl: "tpl/common/layouts/blank.html?time=" + timecache,
            resolve: {
                loadCSS: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load(["fontawesome", "simplelineicon"]);
                    }
                ]
            }
        }).state("page.login", {
            url: "/login",
            templateUrl: "tpl/common/pages/login.html?time=" + timecache,
            resolve: {
                loadMyCtrl: ["$ocLazyLoad",
                    function($ocLazyLoad) {
                        return $ocLazyLoad.load({
                            files: ["tpl/site/login.js?time=" + timecache]
                        });
                    }
                ]
            }
        }).state("page.404", {
            url: "/404",
            templateUrl: "tpl/common/pages/404.html"
        }).state("page.500", {
            url: "/500",
            templateUrl: "tpl/common/pages/500.html"
        });

        function authenticate($q, UserService, $state, $transitions, $location, $rootScope) {
            var deferred = $q.defer();
            if (UserService.isAuth()) {
                deferred.resolve();
                var fromState = $state;
                var globalmenu = ["page.login", "pengguna.profil", "app.main", "page.500", "app.generator"];
                $transitions.onStart({}, function($transition$) {
                    var toState = $transition$.$to();
                    if ($rootScope.user.akses[toState.name.replace(".", "_")] || globalmenu.indexOf(toState.name)) {} else {
                        $state.target("page.500")
                    }
                });
            } else {
                $location.path("/login");
            }
            return deferred.promise;
        }
    }
]);