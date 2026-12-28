Optional development regression test (not needed to run the PHP app):

Install linkedom in a temporary directory, then set NODE_PATH to that node_modules
and run node tests/regression-v5.cjs from the project. The test uses PDF/API/DOM
substitutes; it does not replace testing MySQL or native WebGL in a browser.
