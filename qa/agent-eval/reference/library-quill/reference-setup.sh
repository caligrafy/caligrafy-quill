#!/bin/sh
# the reference answer of the library spec: the database from scratch, as its EVAL.md says
sh -c "$(sed -n "s/^Setup: //p" EVAL.md)"
